<?php

declare(strict_types=1);

namespace App\Http\Validation;

use Closure;
use InvalidArgumentException;

final class Parameter
{
    /** @param Closure(mixed): mixed $validate */
    public function __construct(private readonly Closure $validate)
    {
    }

    public function validate(mixed $value): mixed
    {
        return ($this->validate)($value);
    }

    public static function requiredText(?int $maxLength = null): self
    {
        return new self(static function (mixed $value) use ($maxLength): string {
            if (!is_string($value) || trim($value) === '') {
                throw new InvalidArgumentException('Enter a non-empty string.');
            }

            if (!mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
                throw new InvalidArgumentException('Enter valid UTF-8 text without null bytes.');
            }

            $value = trim($value);
            if ($maxLength !== null && mb_strlen($value, 'UTF-8') > $maxLength) {
                throw new InvalidArgumentException("Use at most $maxLength characters.");
            }

            return $value;
        });
    }
}
