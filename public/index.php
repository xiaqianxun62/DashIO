<?php

declare(strict_types=1);

use CodeIgniter\Boot;

/*
 * CodeIgniter 4 前端控制器。
 * 兼容 4.5+ 的 Boot 启动方式与 4.4 的 bootstrap.php 启动方式。
 * 站点根目录保持为 public/ 的上一级，静态资源仍从 assets/ 直接访问。
 */

$root = dirname(__DIR__);

define('ROOTPATH', $root . DIRECTORY_SEPARATOR);
define('APP_NAMESPACE', 'App');
define('APPPATH', ROOTPATH . 'app' . DIRECTORY_SEPARATOR);
define('BASEPATH', ROOTPATH . 'vendor' . DIRECTORY_SEPARATOR . 'codeigniter4' . DIRECTORY_SEPARATOR . 'framework' . DIRECTORY_SEPARATOR . 'system' . DIRECTORY_SEPARATOR);
define('FCPATH', __DIR__ . DIRECTORY_SEPARATOR);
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

$pathsFile = APPPATH . 'Config' . DIRECTORY_SEPARATOR . 'Paths.php';
require_once $pathsFile;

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
