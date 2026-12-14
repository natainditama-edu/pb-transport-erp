<?php

namespace App\Libraries;

/**
 * Random login passwords for staff accounts: 4 groups of 5 characters (about 113 bits of entropy).
 */
final class PasswordGenerator
{
    // Omits 0, O, 1, l and I so the password can be read aloud or copied by hand without mistakes.
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';

    private const BCRYPT_COST = 12;

    public static function generate(): string
    {
        $max    = strlen(self::ALPHABET) - 1;
        $groups = [];

        for ($g = 0; $g < 4; $g++) {
            $group = '';
            for ($i = 0; $i < 5; $i++) {
                $group .= self::ALPHABET[random_int(0, $max)];
            }
            $groups[] = $group;
        }

        return implode('-', $groups);
    }

    public static function hash(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => self::BCRYPT_COST]);
    }
}
