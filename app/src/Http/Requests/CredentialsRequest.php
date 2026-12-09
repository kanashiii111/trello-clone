<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\HttpRequest;
use App\Http\Validation\Parameter;
use InvalidArgumentException;

abstract class CredentialsRequest extends ActionRequest
{
    protected function input(HttpRequest $request): array
    {
        return $request->jsonBody();
    }

    protected function rules(): array
    {
        return [
            'email' => new Parameter(static function (mixed $value): string {
                $email = is_string($value) ? strtolower(trim($value)) : '';
                if (strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new InvalidArgumentException('Enter a valid email address.');
                }
                return $email;
            }),
            'password' => new Parameter(static function (mixed $value): string {
                if (!is_string($value) || $value === '' || strlen($value) > 72 || str_contains($value, "\0")) {
                    throw new InvalidArgumentException('Enter a password of at most 72 bytes without null bytes.');
                }
                return $value;
            }),
        ];
    }
}
