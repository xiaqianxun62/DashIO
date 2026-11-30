# Spring Boot 常用中间件

> 一份「接得上、跑得起来」的速查：每个中间件给依赖坐标、最小可用配置、一段典型代码，以及面试里最常被追问的点。
> 约定：示例基于 Spring Boot 3.x + JDK 17，依赖版本交给 `spring-boot-dependencies` 管理，不写死版本号。

## 选型与总览

### 一张表看清用哪个

| 中间件 | 解决什么问题 | 典型场景 | Starter / 依赖 |
| --- | --- | --- | --- |
| Redis | 缓存、计数、分布式锁 | 热点数据、验证码、排行榜、限流 | `spring-boot-starter-data-redis` |
| RabbitMQ | 可靠消息、削峰 | 下单后异步扣库存、邮件通知、延迟队列 | `spring-boot-starter-amqp` |
| Kafka | 高吞吐日志/事件流 | 埋点、binlog 同步、流式计算 | `spring-kafka` |
| MySQL + 连接池 | 关系型存储 | 业务主库 | `spring-boot-starter-jdbc` / `mybatis-plus-boot-starter` |
| Elasticsearch | 全文检索、聚合 | 商品搜索、日志检索 | `spring-boot-starter-data-elasticsearch` |
| MinIO / OSS | 对象存储 | 图片、附件、音视频 | `minio` / `aliyun-sdk-oss` |
| Nacos | 注册中心 + 配置中心 | 微服务发现、动态配置 | `nacos-discovery` / `nacos-config` |
| Sentinel | 限流、熔断、降级 | 保护下游、热点参数限流 | `sentinel-spring-boot-starter` |
| XXL-JOB | 分布式定时任务 | 报表、对账、清理任务 | `xxl-job-core` |
| Seata | 分布式事务 | 跨服务下单扣款 | `seata-spring-boot-starter` |
| Gateway | 统一入口、路由、鉴权 | 微服务网关 | `spring-cloud-starter-gateway` |
| Micrometer | 指标暴露 | Prometheus 监控、JVM 指标 | `spring-boot-starter-actuator` + `micrometer-registry-prometheus` |

**选型口诀**：先看「要不要持久化消息」（要 → Kafka/RocketMQ，不要 → Redis Pub/Sub）；再看「要不要低延迟可靠投递」（要 → RabbitMQ）；缓存类一律先想清楚失效与穿透，再谈集群。

### 中间件接入的通用套路

1. 引依赖 → 2. `application.yml` 配连接 → 3. 注入客户端 Bean（多数 Starter 自动装配）→ 4. 写 `@Configuration` 定制序列化/线程池/重试 → 5. 加健康检查与降级开关。
2. 所有中间件连接参数都走环境变量覆盖（`${REDIS_HOST:localhost}`），避免测试/生产写死。
3. 客户端都要配超时：**连接超时 > 读超时** 是事故高发点，读超时要小于接口 SLA。

## Redis 缓存

### 引入依赖与最小配置

```xml
<dependency>
  <groupId>org.springframework.boot</groupId>
  <artifactId>spring-boot-starter-data-redis</artifactId>
</dependency>
<dependency>
  <groupId>org.apache.commons</groupId>
  <artifactId>commons-pool2</artifactId>
</dependency>
```

```yaml
spring:
  data:
    redis:
      host: ${REDIS_HOST:127.0.0.1}
      port: 6379
      password: ${REDIS_PASSWORD:}
      database: 0
      timeout: 2s
      lettuce:
        pool:
          max-active: 16
          max-idle: 8
          min-idle: 2
          max-wait: 1s
```

**注意**：Spring Boot 3 起配置前缀是 `spring.data.redis`，2.x 时代是 `spring.redis`，升级时最容易踩这个坑。

### RedisTemplate 序列化怎么配

默认 `JdkSerializationRedisSerializer` 会把 key 写成带类型前缀的乱码，线上排查很难受。统一改成 String key + JSON value：

```java
@Configuration
public class RedisConfig {
    @Bean
    public RedisTemplate<String, Object> redisTemplate(RedisConnectionFactory factory) {
        RedisTemplate<String, Object> t = new RedisTemplate<>();
        t.setConnectionFactory(factory);
        StringRedisSerializer keySer = new StringRedisSerializer();
        GenericJackson2JsonRedisSerializer valSer = new GenericJackson2JsonRedisSerializer();
        t.setKeySerializer(keySer);
        t.setHashKeySerializer(keySer);
        t.setValueSerializer(valSer);
        t.setHashValueSerializer(valSer);
        return t;
    }
}
```

`GenericJackson2JsonRedisSerializer` 会在 JSON 里写 `@class`，跨语言/跨版本读的时候要留意；纯字符串场景直接用 `StringRedisTemplate` 更省事。

### 缓存穿透、击穿、雪崩

| 问题 | 现象 | 处理 |
| --- | --- | --- |
| 穿透 | 查不存在的数据，每次都打库 | 空值缓存（TTL 短，如 60s）+ 布隆过滤器 |
| 击穿 | 热点 key 过期瞬间大量并发回源 | 互斥锁重建 / 逻辑过期（value 里存过期时间，异步刷新） |
| 雪崩 | 大批 key 同一时刻失效 | TTL 加随机抖动（`base + random(0, 300s)`） |

```java
public String get(String key) {
    String v = stringRedisTemplate.opsForValue().get(key);
    if (v != null) return v.isEmpty() ? null : v;          // 空值缓存直接返回
    String lockKey = "lock:" + key;
    boolean locked = Boolean.TRUE.equals(stringRedisTemplate.opsForValue()
            .setIfAbsent(lockKey, "1", Duration.ofSeconds(10)));
    if (!locked) {                                          // 没抢到锁，短暂等待后重试读缓存
        sleep(50);
        return get(key);
    }
    try {
        v = loadFromDb(key);
        stringRedisTemplate.opsForValue()
                .set(key, v == null ? "" : v, Duration.ofSeconds(300 + ThreadLocalRandom.current().nextInt(300)));
        return v;
    } finally {
        stringRedisTemplate.delete(lockKey);
    }
}
```

### 分布式锁（Redisson）

```xml
<dependency>
  <groupId>org.redisson</groupId>
  <artifactId>redisson-spring-boot-starter</artifactId>
</dependency>
```

```java
@Autowired private RedissonClient redisson;

public void doOnce(String orderId) {
    RLock lock = redisson.getLock("lock:order:" + orderId);
    // 不写 leaseTime，交给看门狗每 10s 续期；写了 leaseTime 就不会续期
    if (!lock.tryLock(3, TimeUnit.SECONDS)) {
        throw new IllegalStateException("重复操作");
    }
    try {
        // 业务
    } finally {
        if (lock.isHeldByCurrentThread()) lock.unlock();
    }
}
```

**追问点**：为什么不能用 `setnx` + `expire` 两条命令？因为非原子，中途宕机会留下永久锁；`SET key value NX PX 30000` 才是正确的单命令写法。

### 缓存注解与失效策略

```java
@Cacheable(value = "user", key = "#id", unless = "#result == null")
public UserDTO detail(Long id) { return mapper.selectById(id); }

@CacheEvict(value = "user", key = "#id")
public void update(Long id, UserDTO dto) { /* 更新库 */ }
```

默认 `RedisCacheManager` 用 Jdk 序列化、TTL 无限；生产建议自定义 `RedisCacheConfiguration`：`entryTtl(Duration.ofMinutes(30))`、`disableCachingNullValues()`、value 用 JSON。

**更新策略**：优先「先更库、再删缓存」，不要「更新缓存」；删失败就发消息重试，别在事务里删缓存（事务未提交时删了会被并发读回旧值）。

## 消息队列 RabbitMQ

### 依赖、配置与交换机声明

```xml
<dependency>
  <groupId>org.springframework.boot</groupId>
  <artifactId>spring-boot-starter-amqp</artifactId>
</dependency>
```

```yaml
spring:
  rabbitmq:
    host: ${MQ_HOST:127.0.0.1}
    port: 5672
    username: guest
    password: guest
    virtual-host: /
    listener:
      simple:
        acknowledge-mode: manual      # 手动 ack，失败可重回队列
        prefetch: 20                  # 每个消费者未 ack 上限
        retry:
          enabled: true
          max-attempts: 3
          initial-interval: 1s
```

```java
@Configuration
public class RabbitConfig {
    public static final String ORDER_EX = "order.exchange";
    public static final String ORDER_Q  = "order.queue";
    public static final String ORDER_RK = "order.created";

    @Bean
    public TopicExchange orderExchange() { return new TopicExchange(ORDER_EX, true, false); }

    @Bean
    public Queue orderQueue() {
        return QueueBuilder.durable(ORDER_Q)
                .deadLetterExchange("dlx.exchange")     // 死信交换机
                .deadLetterRoutingKey("order.dead")
                .build();
    }

    @Bean
    public Binding orderBinding() { return BindingBuilder.bind(orderQueue()).to(orderExchange()).with("order.*"); }

    @Bean
    public Jackson2JsonMessageConverter messageConverter() { return new Jackson2JsonMessageConverter(); }
}
```

### 发送与消费

```java
@Autowired private RabbitTemplate rabbitTemplate;

public void send(Long orderId) {
    rabbitTemplate.convertAndSend(RabbitConfig.ORDER_EX, "order.created",
            new OrderEvent(orderId), msg -> { msg.getMessageProperties().setMessageId("order-" + orderId); return msg; });
}

@RabbitListener(queues = RabbitConfig.ORDER_Q)
public void onOrder(OrderEvent event, Channel channel,
                    @Header(AmqpHeaders.DELIVERY_TAG) long tag) throws IOException {
    try {
        handle(event);
        channel.basicAck(tag, false);
    } catch (Exception e) {
        // requeue=false 进死信队列，避免无限重投打爆队列
        channel.basicNack(tag, false, false);
    }
}
```

**可靠性三件套**：生产者确认（`publisher-confirm-type: correlated`）、队列与消息持久化、消费者手动 ack。三者缺一，谈「消息不丢」都是空话。

### 延迟队列与幂等

- 延迟：插件 `x-delayed-message` 交换机，或「TTL 队列 + 死信交换机」组合（无需插件，通用）。
- 顺序：单队列单消费者才能保证；要并发又想有序，就按业务键 hash 到不同队列。
- 幂等：消息体带业务唯一键（订单号 + 事件类型），消费前 `SETNX` 或查去重表，重复直接 ack。

## 消息队列 Kafka

### 依赖与生产端配置

```xml
<dependency>
  <groupId>org.springframework.kafka</groupId>
  <artifactId>spring-kafka</artifactId>
</dependency>
```

```yaml
spring:
  kafka:
    bootstrap-servers: ${KAFKA_HOST:127.0.0.1}:9092
    producer:
      acks: all                  # 等所有 ISR 确认
      retries: 3
      key-serializer: org.apache.kafka.common.serialization.StringSerializer
      value-serializer: org.springframework.kafka.support.serializer.JsonSerializer
      properties:
        enable.idempotence: true  # 幂等生产，防重试重复
        max.in.flight.requests.per.connection: 1
    consumer:
      group-id: order-consumer
      auto-offset-reset: earliest
      enable-auto-commit: false   # 手动提交，避免「消费失败但 offset 已提交」
      max-poll-records: 200
```

### 发送与批量监听

```java
@Autowired private KafkaTemplate<String, Object> kafkaTemplate;

public void emit(String key, Object payload) {
    kafkaTemplate.send("order-events", key, payload)
            .whenComplete((r, ex) -> {
                if (ex != null) log.error("kafka send fail key={}", key, ex);
            });
}

@KafkaListener(topics = "order-events", concurrency = "3")
public void onEvents(List<OrderEvent> batch, Acknowledgment ack) {
    for (OrderEvent e : batch) handle(e);
    ack.acknowledge();            // 批处理完统一提交
}
```

**关键参数**：`acks=all` + `enable.idempotence=true` 是「不丢不重」的前提；`max.poll.interval.ms` 小于批处理耗时会被踢出消费组，大批量要调大或减小 `max.poll.records`。

### 分区、顺序与积压

- 同一 key 一定进同一分区 → 同 key 有序；分区数决定并行上限，只能增不能减。
- 积压排查顺序：消费线程数（`concurrency`）→ 单条耗时 → `max.poll.records` → 是否频繁 rebalance。
- 重复消费天然存在（at-least-once），业务侧必须幂等：唯一键 + 去重表 / Redis 标记。

## 数据访问与连接池

### HikariCP 常用参数

```yaml
spring:
  datasource:
    url: jdbc:mysql://${DB_HOST:127.0.0.1}:3306/demo?useSSL=false&serverTimezone=Asia/Shanghai&rewriteBatchedStatements=true
    username: ${DB_USER:root}
    password: ${DB_PASS:}
    hikari:
      maximum-pool-size: 10          # 约等于 (CPU 核数 × 2) + 磁盘数
      minimum-idle: 5
      connection-timeout: 3000       # 拿不到连接最多等 3s
      idle-timeout: 600000
      max-lifetime: 1800000          # 必须小于 MySQL wait_timeout
      connection-test-query: SELECT 1
```

**常见事故**：`max-lifetime` 大于数据库 `wait_timeout` → 连接被服务端掐断，应用拿到坏连接报 `Communications link failure`。

### MyBatis-Plus 分页与乐观锁

```java
@Configuration
public class MybatisPlusConfig {
    @Bean
    public MybatisPlusInterceptor mybatisPlusInterceptor() {
        MybatisPlusInterceptor i = new MybatisPlusInterceptor();
        i.addInnerInterceptor(new PaginationInnerInterceptor(DbType.MYSQL));
        i.addInnerInterceptor(new OptimisticLockerInnerInterceptor());
        i.addInnerInterceptor(new BlockAttackInnerInterceptor());   // 拦截无 where 的 update/delete
        return i;
    }
}
```

```java
Page<User> page = new Page<>(1, 10);
mapper.selectPage(page, Wrappers.<User>lambdaQuery().eq(User::getStatus, 1));
```

### 事务边界

- `@Transactional` 只对 `public` 方法生效（代理调用），同类内部自调用不走代理。
- 默认只回滚 `RuntimeException`；受检异常要写 `rollbackFor = Exception.class`。
- 事务里别做远程调用/发消息：持锁时间长，还可能出现「消息已发、事务回滚」。

## 搜索 Elasticsearch

### Spring Data ES 与索引

```xml
<dependency>
  <groupId>org.springframework.boot</groupId>
  <artifactId>spring-boot-starter-data-elasticsearch</groupId>
</dependency>
```

```yaml
spring:
  elasticsearch:
    uris: ${ES_URI:http://127.0.0.1:9200}
    username: ${ES_USER:}
    password: ${ES_PASS:}
    connection-timeout: 3s
    socket-timeout: 10s
```

```java
@Document(indexName = "product")
public class ProductDoc {
    @Id private Long id;
    @Field(type = FieldType.Text, analyzer = "ik_max_word") private String title;
    @Field(type = FieldType.Keyword) private String brand;
    @Field(type = FieldType.Double) private BigDecimal price;
}

@Repository
public interface ProductRepo extends ElasticsearchRepository<ProductDoc, Long> {
    List<ProductDoc> findByTitle(String title);
}
```

### 复杂查询与写入

```java
@Autowired private ElasticsearchOperations ops;

public List<ProductDoc> search(String kw, double min, double max) {
    Criteria c = new Criteria("title").matches(kw)
            .and(new Criteria("price").greaterThanEqual(min).lessThanEqual(max));
    Query q = new CriteriaQuery(c, PageRequest.of(0, 20));
    return ops.search(q, ProductDoc.class).getSearchHits().stream()
            .map(SearchHit::getContent).toList();
}
```

**注意**：ES 不是数据库，别拿它当唯一存储；写入要批量（`saveAll` / BulkProcessor），否则单条 refresh 会把索引打慢。中文分词装 `analysis-ik` 插件，否则 `standard` 分词会把「Spring Boot」拆成单字母。

## 对象存储 MinIO / OSS

### MinIO 客户端配置

```xml
<dependency>
  <groupId>io.minio</groupId>
  <artifactId>minio</artifactId>
  <version>8.5.10</version>
</dependency>
```

```yaml
minio:
  endpoint: ${MINIO_ENDPOINT:http://127.0.0.1:9000}
  access-key: ${MINIO_AK:minioadmin}
  secret-key: ${MINIO_SK:minioadmin}
  bucket: files
```

```java
@Bean
public MinioClient minioClient(@Value("${minio.endpoint}") String ep,
                               @Value("${minio.access-key}") String ak,
                               @Value("${minio.secret-key}") String sk) {
    return MinioClient.builder().endpoint(ep).credentials(ak, sk).build();
}

public String upload(MultipartFile f, String object) throws Exception {
    client.putObject(PutObjectArgs.builder()
            .bucket(bucket).object(object)
            .stream(f.getInputStream(), f.getSize(), -1)
            .contentType(f.getContentType())
            .build());
    return client.getPresignedObjectUrl(GetPresignedObjectUrlArgs.builder()
            .method(Method.GET).bucket(bucket).object(object).expiry(7, TimeUnit.DAYS).build());
}
```

**要点**：大文件用分片上传（`uploadObject` 自动分片）；下载链接用预签名，别把 AK/SK 暴露给前端；桶策略设私有 + CDN 回源。

## 注册与配置中心 Nacos

### 接入配置中心

```xml
<dependency>
  <groupId>com.alibaba.cloud</groupId>
  <artifactId>spring-cloud-starter-alibaba-nacos-config</artifactId>
</dependency>
```

```yaml
spring:
  application:
    name: order-service
  config-import:
    - optional:nacos:${spring.application.name}.yaml
  cloud:
    nacos:
      server-addr: ${NACOS_ADDR:127.0.0.1:8848}
      config:
        file-extension: yaml
        refresh-enabled: true
```

```java
@RestController
@RefreshScope      // 配置变更后自动重建 Bean
public class FlagController {
    @Value("${feature.newCheckout:false}") private boolean newCheckout;
}
```

**坑点**：`@RefreshScope` 的 Bean 在刷新时会重建，别把连接池/线程池放进去；配置改动没有版本回滚，重要开关建议配合 Sentinel 或数据库兜底。

## 限流熔断 Sentinel

### 资源与规则

```xml
<dependency>
  <groupId>com.alibaba.cloud</groupId>
  <artifactId>spring-cloud-starter-alibaba-sentinel</artifactId>
</dependency>
```

```yaml
spring:
  cloud:
    sentinel:
      transport:
        dashboard: ${SENTINEL_DASHBOARD:127.0.0.1:8080}
      eager: true          # 启动即建立心跳，不用等第一次请求
```

```java
@Service
public class OrderService {
    @SentinelResource(value = "createOrder",
            blockHandler = "createOrderBlocked",       // 被限流/熔断时走这里
            fallback = "createOrderFallback")          // 其它异常降级
    public String create(Long id) { return doCreate(id); }

    public String createOrderBlocked(Long id, BlockException ex) { return "系统繁忙，请稍后再试"; }
    public String createOrderFallback(Long id, Throwable t) { return "降级结果"; }
}
```

规则在控制台配（QPS / 线程数 / 慢调用比例 / 异常比例），代码里只留注解与兜底方法。`blockHandler` 必须与原方法同参数 + 末尾 `BlockException`。

## 分布式定时任务 XXL-JOB

### 执行器接入

```xml
<dependency>
  <groupId>com.xuxueli</groupId>
  <artifactId>xxl-job-core</artifactId>
  <version>2.4.1</version>
</dependency>
```

```yaml
xxl:
  job:
    admin:
      addresses: ${XXL_ADMIN:http://127.0.0.1:8080/xxl-job-admin}
    executor:
      appname: order-executor
      address: ""
      ip: ""
      port: 9999
      logpath: ./logs/xxl-job
      logretentiondays: 30
    accessToken: ${XXL_TOKEN:default_token}
```

```java
@XxlJob("dailyReconcile")
public void dailyReconcile() {
    XxlJobHelper.log("开始对账");
    try {
        reconcileService.run();
        XxlJobHelper.handleSuccess("对账完成");
    } catch (Exception e) {
        XxlJobHelper.handleFail("对账失败：" + e.getMessage());
    }
}
```

**注意**：任务要幂等（可能被重复触发）；长任务配超时时间，否则阻塞整个执行器线程池；分片广播用 `XxlJobHelper.getShardIndex()/getShardTotal()` 做水平拆分。

## 分布式事务 Seata

### AT 模式接入

```xml
<dependency>
  <groupId>io.seata</groupId>
  <artifactId>seata-spring-boot-starter</artifactId>
  <version>2.0.0</version>
</dependency>
```

```yaml
seata:
  enabled: true
  application-id: order-service
  tx-service-group: order_tx_group
  service:
    vgroup-mapping:
      order_tx_group: default
    grouplist:
      default: ${SEATA_SERVER:127.0.0.1:8091}
  registry:
    type: nacos
    nacos:
      server-addr: ${NACOS_ADDR:127.0.0.1:8848}
```

```java
@GlobalTransactional(name = "create-order", rollbackFor = Exception.class)
public void createOrder(OrderDTO dto) {
    orderMapper.insert(dto.toEntity());
    storageClient.deduct(dto.getSkuId(), dto.getCount());   // 远程服务
    accountClient.debit(dto.getUserId(), dto.getAmount());  // 远程服务
}
```

**前提**：每个参与方库都要有 `undo_log` 表；AT 模式靠数据源代理生成前后镜像，别在事务里手动改镜像。TCC 模式适合非数据库资源（如扣减外部账户）。

## 网关 Spring Cloud Gateway

### 路由与过滤器

```yaml
spring:
  cloud:
    gateway:
      routes:
        - id: order
          uri: lb://order-service
          predicates:
            - Path=/api/order/**
          filters:
            - StripPrefix=1
            - name: RequestRateLimiter
              args:
                redis-rate-limiter.replenishRate: 100
                redis-rate-limiter.burstCapacity: 200
      globalcors:
        cors-configurations:
          '[/**]':
            allowedOrigins: "*"
            allowedMethods: "*"
```

```java
@Component
public class AuthFilter implements GlobalFilter, Ordered {
    @Override
    public Mono<Void> filter(ServerWebExchange ex, GatewayFilterChain chain) {
        String token = ex.getRequest().getHeaders().getFirst("Authorization");
        if (token == null) {
            ex.getResponse().setStatusCode(HttpStatus.UNAUTHORIZED);
            return ex.getResponse().setComplete();
        }
        return chain.filter(ex);
    }

    @Override
    public int getOrder() { return -100; }   // 越小的值越先执行
}
```

**要点**：网关只做横切关注点（鉴权、限流、日志、灰度），业务逻辑别塞进来；`lb://` 依赖注册中心，服务名必须与 Nacos 注册名一致。

## 监控与可观测

### Actuator + Prometheus

```xml
<dependency>
  <groupId>org.springframework.boot</groupId>
  <artifactId>spring-boot-starter-actuator</artifactId>
</dependency>
<dependency>
  <groupId>io.micrometer</groupId>
  <artifactId>micrometer-registry-prometheus</artifactId>
</dependency>
```

```yaml
management:
  endpoints:
    web:
      exposure:
        include: health,info,prometheus
  endpoint:
    health:
      show-details: when_authorized
  metrics:
    tags:
      application: ${spring.application.name}
```

**安全**：`/actuator` 必须限制来源（内网或网关鉴权），`env`、`heapdump` 端点绝不能对外；`health` 里自定义 `HealthIndicator` 把 Redis/DB/MQ 连通性纳进来，比只看进程存活有用。

### 日志与链路

- 日志输出 JSON（`logstash-logback-encoder`），字段固定 `traceId / userId / cost`，否则 ELK 里没法聚合。
- 链路追踪接 Micrometer Tracing（Boot 3）或 SkyWalking Agent；跨 MQ 时把 `traceId` 塞进消息头，消费端还原上下文。
- 慢 SQL：开 `spring.datasource.hikari` 无内置慢日志，靠 MyBatis 拦截器或 Druid 的 `stat` 过滤器。
