<?php

declare(strict_types=1);

use CodeIgniter\Boot;

/*
 * CodeIgniter 4 前端控制器（站点根目录入口）。
 * 旧首页逻辑已迁移到 App\Controllers\Home。
 */

define('ROOTPATH', __DIR__ . DIRECTORY_SEPARATOR);
define('APP_NAMESPACE', 'App');
define('APPPATH', ROOTPATH . 'app' . DIRECTORY_SEPARATOR);
define('BASEPATH', ROOTPATH . 'vendor' . DIRECTORY_SEPARATOR . 'codeigniter4' . DIRECTORY_SEPARATOR . 'framework' . DIRECTORY_SEPARATOR . 'system' . DIRECTORY_SEPARATOR);
define('FCPATH', ROOTPATH);
define('WRITEPATH', ROOTPATH . 'writable' . DIRECTORY_SEPARATOR);

$vendorAutoload = ROOTPATH . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
if (!is_file($vendorAutoload)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "CodeIgniter 依赖尚未安装。请在项目根目录运行：composer install\n";
    echo "共享主机环境请在本地 composer install 后，把 vendor/ 一起上传。\n";
    exit;
}

require_once $vendorAutoload;

// CI4 Boot 依赖的 Composer 路径常量（标准流程由 Config/Constants.php 定义）
defined('COMPOSER_PATH') || define('COMPOSER_PATH', $vendorAutoload);

$pathsFile = APPPATH . 'Config' . DIRECTORY_SEPARATOR . 'Paths.php';
require_once $pathsFile;
require_once APPPATH . 'Config' . DIRECTORY_SEPARATOR . 'Constants.php';

/** @var \Config\Paths $paths */
$paths = new \Config\Paths();
$system = rtrim($paths->systemDirectory, '\\/ ');

if (is_file($system . DIRECTORY_SEPARATOR . 'Boot.php')) {
    require_once $system . DIRECTORY_SEPARATOR . 'Boot.php';
    exit(Boot::bootWeb($paths));
}

$bootstrap = $system . DIRECTORY_SEPARATOR . 'bootstrap.php';
if (is_file($bootstrap)) {
    require_once $bootstrap;
    return;
}

http_response_code(500);
header('Content-Type: text/plain; charset=utf-8');
echo '找不到 CodeIgniter 启动文件：Boot.php / bootstrap.php';
exit;
