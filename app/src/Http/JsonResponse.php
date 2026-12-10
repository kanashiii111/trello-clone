<?php

declare(strict_types=1);

namespace App\Http;

final class JsonResponse
{
    public function __construct(
        public readonly array $data,
        public readonly int $status = 200,
        private readonly array $headers = [],
    ) {
    }

    public static function fromError(HttpException $exception, bool $frontend = false): self
    {
        $error = ['message' => $exception->getMessage()];
        if ($exception->errors !== []) {
            $error['fields'] = $exception->errors;
        }

        $data = $frontend ? ['is_successful' => false] : [];
        return new self($data + ['error' => $error], $exception->status, $exception->headers);
    }

    public function send(): void
    {
        $body = json_encode($this->data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        http_response_code($this->status);
        header('Content-Type: application/json; charset=utf-8');
        foreach ($this->headers as $name => $value) {
            header("$name: $value");
        }
        echo $body;
    }
}
