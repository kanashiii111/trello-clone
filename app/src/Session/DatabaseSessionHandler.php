<?php

declare(strict_types=1);

namespace App\Session;

use Illuminate\Database\ConnectionInterface;
use SessionHandlerInterface;
use SessionUpdateTimestampHandlerInterface;

final class DatabaseSessionHandler implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    private ?string $lockedId = null;

    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly int $lifetime,
    ) {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        if ($this->lockedId !== null) {
            $this->database->selectOne(
                'SELECT pg_advisory_unlock(hashtextextended(?, 0))',
                [$this->lockedId],
            );
            $this->lockedId = null;
        }

        return true;
    }

    public function validateId(string $id): bool
    {
        $this->lock($id);
        return $this->database->table('sessions')
            ->where('id_hash', self::hashId($id))
            ->where('expires_at', '>', time())
            ->exists();
    }

    public function read(string $id): string|false
    {
        $this->lock($id);
        $payload = $this->database->table('sessions')
            ->where('id_hash', self::hashId($id))
            ->where('expires_at', '>', time())
            ->value('payload');

        return $payload === null ? '' : base64_decode($payload, true);
    }

    public function write(string $id, string $data): bool
    {
        $this->lock($id);
        $this->database->table('sessions')->upsert([
            'id_hash' => self::hashId($id),
            'payload' => base64_encode($data),
            'expires_at' => time() + $this->lifetime,
        ], ['id_hash'], ['payload', 'expires_at']);

        return true;
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }

    public function destroy(string $id): bool
    {
        $this->lock($id);
        $this->database->table('sessions')->where('id_hash', self::hashId($id))->delete();

        return true;
    }

    public function gc(int $max_lifetime): int
    {
        return $this->database->table('sessions')->where('expires_at', '<=', time())->delete();
    }

    private function lock(string $id): void
    {
        $hash = self::hashId($id);
        if ($this->lockedId === $hash) {
            return;
        }

        $this->close();
        $this->database->selectOne('SELECT pg_advisory_lock(hashtextextended(?, 0))', [$hash]);
        $this->lockedId = $hash;
    }

    private static function hashId(string $id): string
    {
        return hash('sha256', $id);
    }
}
