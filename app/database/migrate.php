<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Filesystem\Filesystem;

$database = Database::connection();
$database->transaction(static function () use ($database): void {
    // Serialize schema changes and updates to migration history.
    $database->selectOne('SELECT pg_advisory_xact_lock(?, ?)', [1414677842, 1]);

    $resolver = Database::boot()->getDatabaseManager();
    $repository = new DatabaseMigrationRepository($resolver, 'migrations');
    $migrator = new Migrator($repository, $resolver, new Filesystem());
    if (!$repository->repositoryExists()) {
        $repository->createRepository();
    }

    $migrator->run(__DIR__ . '/migrations');
});

echo "Migrations completed.\n";
