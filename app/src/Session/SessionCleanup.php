<?php

declare(strict_types=1);

namespace App\Session;

use App\Database;
use RuntimeException;

final class SessionCleanup
{
    public static function run(): int
    {
        $database = Database::connection();

        return $database->transaction(static function () use ($database): int {
            $state = $database->table('session_cleanup_state')->where('id', 1);
            if ($state->lockForUpdate()->first() === null) {
                throw new RuntimeException('Session cleanup state is missing.');
            }

            $deleted = Session::handler()->gc(0);
            $state->update(['last_success_at' => time(), 'last_deleted' => $deleted]);

            return $deleted;
        });
    }

    /** @return array{last_success_at: int, last_deleted: int} */
    public static function snapshot(): array
    {
        $state = Database::connection()->table('session_cleanup_state')->where('id', 1)->first();
        if ($state === null) {
            throw new RuntimeException('Session cleanup state is missing.');
        }

        return [
            'last_success_at' => (int) $state->last_success_at,
            'last_deleted' => (int) $state->last_deleted,
        ];
    }
}
