<?php

declare(strict_types=1);

use App\Database;
use App\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        $this->schema->create('session_cleanup_state', static function (Blueprint $table): void {
            $table->smallInteger('id')->primary();
            $table->bigInteger('last_success_at')->nullable();
            $table->bigInteger('last_deleted')->default(0);
        });
        Database::connection()->table('session_cleanup_state')->insert(['id' => 1]);
    }

    public function down(): void
    {
        $this->schema->dropIfExists('session_cleanup_state');
    }
};
