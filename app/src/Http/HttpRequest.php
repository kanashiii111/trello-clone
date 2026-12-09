<?php

declare(strict_types=1);

namespace App\Http;

use JsonException;

final class HttpRequest
{
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query,
        private readonly string $contentType,
        private readonly array $form,
        private readonly string $rawBody,
    ) {
    }

    public static function fromGlobals(): self
    {
        return new self(
            $_SERVER['REQUEST_METHOD'] ?? 'GET',
            explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0],
            $_GET,
            strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0])),
            $_POST,
            file_get_contents('php://input') ?: '',
        );
    }

    public function body(): array
    {
        if (in_array($this->contentType, ['application/x-www-form-urlencoded', 'multipart/form-data'], true)) {
            return $this->form;
        }
        if ($this->rawBody === '' && $this->contentType === '') {
            return [];
        }
        return $this->jsonBody();
    }

    public function jsonBody(): array
    {
        if ($this->contentType !== 'application/json') {
            throw new HttpException(415, 'Unsupported content type.');
        }

        try {
            $parameters = json_decode($this->rawBody, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new HttpException(400, 'Malformed JSON.');
        }

        if (!is_array($parameters) || !str_starts_with(ltrim($this->rawBody), '{')) {
            throw new HttpException(400, 'Expected a JSON object.');
        }

        return $parameters;
    }
}
