<?php

namespace Config;

class Paths
{
    public $systemDirectory;
    public $appDirectory;
    public $writableDirectory;
    public $testsDirectory;
    public $viewDirectory;

    public function __construct()
    {
        $this->systemDirectory   = ROOTPATH . 'vendor' . DIRECTORY_SEPARATOR . 'codeigniter4' . DIRECTORY_SEPARATOR . 'framework' . DIRECTORY_SEPARATOR . 'system';
        $this->appDirectory      = ROOTPATH . 'app';
        $this->writableDirectory = ROOTPATH . 'writable';
        $this->testsDirectory    = ROOTPATH . 'tests';
        $this->viewDirectory     = ROOTPATH . 'app' . DIRECTORY_SEPARATOR . 'Views';
    }
}