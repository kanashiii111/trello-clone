<?php

declare(strict_types=1);

namespace App;

use Illuminate\Database\Migrations\Migration as IlluminateMigration;
use Illuminate\Database\Schema\Builder;

abstract class Migration extends IlluminateMigration
{
    protected readonly Builder $schema;

    public function __construct()
    {
        $this->schema = Database::connection()->getSchemaBuilder();
    }
}
