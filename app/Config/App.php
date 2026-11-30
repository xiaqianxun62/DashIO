<?php
namespace Config;

use CodeIgniter\Config\BaseConfig;

class App extends BaseConfig
{
    public $baseURL = '/';
    public $uriProtocol = 'REQUEST_URI';
    public $allowedHostnames = [];
    public $indexPage = '';
    public $defaultLocale = 'zh-CN';
    public $negotiateLocale = false;
    public $supportedLocales = ['zh-CN'];
    public $appTimezone = 'Asia/Shanghai';
    public $charset = 'UTF-8';
    public $permittedURIChars = 'a-z 0-9~%.:_\-';
    public $forceGlobalSecureRequests = false;
    public $CSPEnabled = false;
    public $proxyIPs = [];

    public function __construct()
    {
        parent::__construct();

        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
        $base   = rtrim(dirname($script), '/');

        if (substr($base, -6) === '/public') {
            $base = substr($base, 0, -6);
        }
        if ($base === '' || $base === '.') {
            $base = '';
        }

        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $scheme = $https ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';

        $this->baseURL = $scheme . '://' . $host . $base . '/';
    }
}