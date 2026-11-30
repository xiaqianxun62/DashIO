<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Filters extends BaseConfig
{
    public $aliases = [
        'csrf' => \CodeIgniter\Filters\CSRF::class,
    ];

    public $globals = [
        'before' => [],
        'after'  => [],
    ];

    public $methods = [
        'post' => ['csrf'],
        'put'  => ['csrf'],
        'patch' => ['csrf'],
        'delete' => ['csrf'],
    ];

    public $filters = [];
}
