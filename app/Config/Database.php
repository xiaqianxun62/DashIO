<?php

namespace Config;

use CodeIgniter\Database\Config;

class Database extends Config
{
    public $default = [];
    public $defaultGroup = 'default';

    public $legacy = [];

    public function __construct()
    {
        parent::__construct();

        $file = ROOTPATH . 'config.php';
        $conf = is_file($file) ? (require $file) : [];
        if (!is_array($conf)) {
            $conf = [];
        }

        if (($conf['driver'] ?? 'mysql') === 'sqlite') {
            $this->default = [
                'DSN'        => '',
                'hostname'   => '',
                'username'   => '',
                'password'   => '',
                'database'   => $conf['sqlite_path'] ?? ROOTPATH . 'data' . DIRECTORY_SEPARATOR . 'quickref.sqlite',
                'DBDriver'   => 'SQLite3',
                'DBPrefix'   => '',
                'pConnect'   => false,
                'DBDebug'    => true,
                'cacheOn'    => false,
                'cacheDB'    => '',
                'charset'    => 'utf8',
                'DBCollat'   => '',
                'pretend'    => false,
                'encrypt'    => false,
                'compress'   => false,
                'strictON'   => false,
                'port'       => '',
                'numberNative' => false,
            ];
        } else {
            $this->default = [
                'DSN'        => '',
                'hostname'   => $conf['host'] ?? '127.0.0.1',
                'username'   => $conf['user'] ?? '',
                'password'   => $conf['pass'] ?? '',
                'database'   => $conf['dbname'] ?? 'techquickref',
                'DBDriver'   => 'MySQLi',
                'DBPrefix'   => '',
                'pConnect'   => false,
                'DBDebug'    => true,
                'cacheOn'    => false,
                'cacheDB'    => '',
                'charset'    => 'utf8mb4',
                'DBCollat'   => 'utf8mb4_general_ci',
                'pretend'    => false,
                'encrypt'    => false,
                'compress'   => false,
                'strictON'   => false,
                'port'       => (int)($conf['port'] ?? 3306),
                'numberNative' => false,
            ];
        }

        $this->legacy = $this->default;
    }
}
