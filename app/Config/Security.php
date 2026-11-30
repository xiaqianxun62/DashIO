<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Security extends BaseConfig
{
    public string $csrfProtection = 'session';
    public bool $tokenRandomize = false;
    public string $tokenName = '_csrf';
    public string $headerName = 'X-CSRF-TOKEN';
    public string $cookieName = 'tqr_csrf';
    public int $expires = 7200;
    public bool $regenerate = true;
    public bool $redirect = false;
}