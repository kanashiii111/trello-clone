<?php

declare(strict_types=1);

namespace App\Config;

use RuntimeException;

final class Config
{
    public static function load(): array
    {
        $environments = require __DIR__ . '/../../config/settings.php';
        $environment = getenv('APP_ENV');
        $environment = $environment === false ? 'local' : $environment;
        if (!isset($environments[$environment])) {
            throw new RuntimeException('Unknown APP_ENV.');
        }

        $settings = $environments[$environment];
        $password = $settings['database']['password'];
        $encryptedPassword = getenv('DB_PASSWORD_ENCRYPTED');
        if (($environment !== 'local' || ($encryptedPassword !== false && $encryptedPassword !== ''))
            && (!is_string($password) || !str_starts_with($password, SecretCipher::PREFIX))) {
            throw new RuntimeException('Expected an encrypted database password.');
        }

        $cipher = null;
        array_walk_recursive($settings, static function (mixed &$value) use (&$cipher): void {
            if (is_string($value) && str_starts_with($value, SecretCipher::PREFIX)) {
                $cipher ??= SecretCipher::fromEnvironment();
                $value = $cipher->decrypt($value);
            }
        });

        return $settings;
    }
}
