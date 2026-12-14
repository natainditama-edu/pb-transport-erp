<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Private file storage locations. Keep these outside the public web root.
 * Override per environment in .env, e.g. storage.identityPhotoDir = /home/app/private/identity
 */
class Storage extends BaseConfig
{
    /** Customer ID card / passport photos, served only through an authenticated route. */
    public string $identityPhotoDir = WRITEPATH . 'uploads/identity';
}
