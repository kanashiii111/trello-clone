<?php

declare(strict_types=1);

namespace App\Session;

use App\Database;
use RuntimeException;

final class Session
{
    private const LIFETIME = 3600;
    private const COOKIE_NAME = 'trello_session';

    public static function hasCookie(): bool
    {
        return isset($_COOKIE[self::COOKIE_NAME]);
    }

    public static function handler(): DatabaseSessionHandler
    {
        return new DatabaseSessionHandler(Database::connection(), self::LIFETIME);
    }

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $https = $_SERVER['HTTPS'] ?? '';
        $secure = getenv('APP_ENV') === 'production' || ($https !== '' && $https !== 'off');
        if (!session_set_save_handler(self::handler(), true) || !session_start([
            'name' => self::COOKIE_NAME,
            'use_strict_mode' => 1,
            'use_only_cookies' => 1,
            'cookie_lifetime' => 0,
            'cookie_path' => '/',
            'cookie_httponly' => 1,
            'cookie_secure' => (int) $secure,
            'cookie_samesite' => 'Lax',
            'gc_probability' => 0,
            'gc_maxlifetime' => self::LIFETIME,
        ])) {
            throw new RuntimeException('Cannot start the database session.');
        }
    }

    public static function destroy(): void
    {
        self::start();
        $cookie = session_get_cookie_params();
        $_SESSION = [];
        if (!session_destroy()) {
            throw new RuntimeException('Cannot destroy the database session.');
        }

        setcookie(self::COOKIE_NAME, '', [
            'expires' => 1,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'],
        ]);
    }
}
