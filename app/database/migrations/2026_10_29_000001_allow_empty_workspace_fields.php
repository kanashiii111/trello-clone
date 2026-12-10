<?php

declare(strict_types=1);

use App\Database;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $database = Database::connection();
        $database->statement('ALTER TABLE board_columns ALTER COLUMN color DROP NOT NULL');
        $database->statement('ALTER TABLE cards ALTER COLUMN color DROP NOT NULL, ALTER COLUMN content DROP NOT NULL');
    }

    public function down(): void
    {
        $database = Database::connection();
        $database->statement("UPDATE board_columns SET color = '' WHERE color IS NULL");
        $database->statement("UPDATE cards SET color = coalesce(color, ''), content = coalesce(content, '') WHERE color IS NULL OR content IS NULL");
        $database->statement('ALTER TABLE board_columns ALTER COLUMN color SET NOT NULL');
        $database->statement('ALTER TABLE cards ALTER COLUMN color SET NOT NULL, ALTER COLUMN content SET NOT NULL');
    }
};
