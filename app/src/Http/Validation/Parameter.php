<?php

declare(strict_types=1);

namespace App\Http\Validation;

use Closure;
use InvalidArgumentException;

final class Parameter
{
    /** @param Closure(mixed): mixed $validate */
    public function __construct(
        private readonly Closure $validate,
        public readonly bool $optional = false,
    )
    {
    }

    public function validate(mixed $value): mixed
    {
        return ($this->validate)($value);
    }

    public function optional(): self
    {
        return new self($this->validate, true);
    }

    public static function integer(int $minimum = 1): self
    {
        return new self(static function (mixed $value) use ($minimum): int {
            $integer = is_int($value) || is_string($value)
                ? filter_var($value, FILTER_VALIDATE_INT, [
                    'options' => ['min_range' => $minimum, 'max_range' => 2147483647],
                ])
                : false;
            if ($integer === false) {
                throw new InvalidArgumentException("Enter an integer from $minimum to 2147483647.");
            }
            return $integer;
        });
    }

    public static function boolean(): self
    {
        return new self(static function (mixed $value): bool {
            if (!is_bool($value)) {
                throw new InvalidArgumentException('Enter true or false.');
            }
            return $value;
        });
    }

    public function nullable(): self
    {
        return new self(fn (mixed $value): mixed => $value === null ? null : $this->validate($value), $this->optional);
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
