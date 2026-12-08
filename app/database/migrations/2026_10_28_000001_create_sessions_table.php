<?php

declare(strict_types=1);

use App\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        $this->schema->create('sessions', static function (Blueprint $table): void {
            $table->string('id_hash', 64)->primary();
            $table->text('payload');
            $table->bigInteger('expires_at')->index();
        });
    }

    public function down(): void
    {
        $this->schema->dropIfExists('sessions');
    }
};
