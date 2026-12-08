<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Filesystem\Filesystem;

$capsule = Database::boot();

$filesystem = new Filesystem();

$resolver = $capsule->getDatabaseManager();
$repository = new DatabaseMigrationRepository($resolver, 'migrations');
$migrator = new Migrator($repository, $resolver, $filesystem);

if (!$repository->repositoryExists()) {
    echo "Creating migrations table...\n";
    $repository->createRepository();
    echo "Migrations table created.\n";
}

$path = __DIR__ . '/../database/migrations';

echo "Running migrations from $path...\n";
$migrator->run($path);

echo "Migrations completed.\n";
