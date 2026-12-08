<?php

declare(strict_types=1);

namespace App\Config;

use RuntimeException;

final class SecretCipher
{
    public const PREFIX = 'enc:v1:';
    private const CIPHER = 'aes-256-gcm';
    private const IV_LENGTH = 12;
    private const TAG_LENGTH = 16;

    public function __construct(private readonly string $key)
    {
        if (strlen($key) !== 32) {
            throw new RuntimeException('APP_CONFIG_KEY must encode 32 bytes in base64.');
        }
    }

    public static function fromEnvironment(): self
    {
        $key = base64_decode((string) getenv('APP_CONFIG_KEY'), true);
        return new self($key === false ? '' : $key);
    }

    public function encrypt(string $plaintext): string
    {
        $iv = random_bytes(self::IV_LENGTH);
        $ciphertext = openssl_encrypt(
            $plaintext, self::CIPHER, $this->key, OPENSSL_RAW_DATA, $iv, $tag, '', self::TAG_LENGTH
        );
        if ($ciphertext === false) {
            throw new RuntimeException('Cannot encrypt configuration value.');
        }

        return self::PREFIX . base64_encode($iv . $tag . $ciphertext);
    }

    public function decrypt(string $value): string
    {
        if (!str_starts_with($value, self::PREFIX)) {
            throw new RuntimeException('Expected an encrypted configuration value.');
        }

        $payload = base64_decode(substr($value, strlen(self::PREFIX)), true);
        $headerLength = self::IV_LENGTH + self::TAG_LENGTH;
        if ($payload === false || strlen($payload) < $headerLength) {
            throw new RuntimeException('Invalid encrypted configuration value.');
        }

        $plaintext = openssl_decrypt(
            substr($payload, $headerLength),
            self::CIPHER,
            $this->key,
            OPENSSL_RAW_DATA,
            substr($payload, 0, self::IV_LENGTH),
            substr($payload, self::IV_LENGTH, self::TAG_LENGTH)
        );
        if ($plaintext === false) {
            throw new RuntimeException('Cannot decrypt configuration value.');
        }

        return $plaintext;
    }
}
