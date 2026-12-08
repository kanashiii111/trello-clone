<?php

declare(strict_types=1);

use App\Config\SecretCipher;

require __DIR__ . '/../src/Config/SecretCipher.php';

try {
    $command = $argv[1] ?? '';
    if ($command === 'keygen') {
        fwrite(STDOUT, base64_encode(random_bytes(32)) . PHP_EOL);
        exit(0);
    }
    if (!in_array($command, ['encrypt', 'decrypt'], true) || $argc !== 2) {
        throw new RuntimeException('Usage: php bin/config.php keygen|encrypt|decrypt (values via stdin)');
    }

    $input = stream_get_contents(STDIN);
    if ($input === false) {
        throw new RuntimeException('Cannot read configuration value from stdin.');
    }
    $cipher = SecretCipher::fromEnvironment();
    fwrite(STDOUT, $command === 'encrypt' ? $cipher->encrypt($input) . PHP_EOL : $cipher->decrypt(trim($input)));
} catch (RuntimeException $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
