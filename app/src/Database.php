<?php

declare(strict_types=1);

namespace App;

use App\Config\Config;
use Illuminate\Database\Capsule\Manager as Capsule;

final class Database
{
    private static ?Capsule $capsule = null;

    public static function boot(): \Illuminate\Database\Capsule\Manager
    {
        if (self::$capsule instanceof \Illuminate\Database\Capsule\Manager) {
            return self::$capsule;
        }

        $capsule = new \Illuminate\Database\Capsule\Manager();

        $capsule->addConnection(Config::load()['database']);

        $capsule->setAsGlobal();
        $capsule->bootEloquent();

        self::$capsule = $capsule;

        return self::$capsule;
    }

    public static function connection(): \Illuminate\Database\ConnectionInterface
    {
        return self::boot()->getConnection();
    }
}