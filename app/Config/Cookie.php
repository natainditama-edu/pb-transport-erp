<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use DateTimeInterface;

class Cookie extends BaseConfig
{
    /**
     * --------------------------------------------------------------------------
     * Cookie Prefix
     * --------------------------------------------------------------------------
     *
     * Set a cookie name prefix if you need to avoid collisions.
     */
    public string $prefix = 'pb_';
    /**
     * --------------------------------------------------------------------------
     * Cookie Expiration
     * --------------------------------------------------------------------------
     *
     * Set the cookie expiration time in seconds.
     */
    public $expires = 0;
    public string $path = '/';
    public string $domain = '';
    public bool $secure = (ENVIRONMENT === 'production');
    public bool $httponly = true;
    public string $samesite = 'Lax';
    public bool $raw = false;
}
