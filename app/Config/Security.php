<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Security extends BaseConfig
{
    public string $csrfProtection = 'session';
    public bool $tokenRandomize = false;
    public string $tokenName = 'pb_csrf_token';
    public string $headerName = 'X-PB-CSRF-TOKEN';
    public string $cookieName = 'pb_csrf_cookie';
    public int $expires = 7200;
    public bool $regenerate = false;
    public bool $redirect = true;
}
