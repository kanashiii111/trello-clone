<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\HttpException;
use App\Http\HttpRequest;
use App\Http\Validation\Parameter;
use InvalidArgumentException;

abstract class ActionRequest
{
    final public function run(HttpRequest $request): mixed
    {
        $input = $this->input($request);
        $parameters = [];
        $errors = [];
        foreach ($this->rules() as $name => $rule) {
            if ($rule->optional && !array_key_exists($name, $input)) {
                continue;
            }
            try {
                $parameters[$name] = $rule->validate($input[$name] ?? null);
            } catch (InvalidArgumentException $exception) {
                $errors[$name] = $exception->getMessage();
            }
        }

        if ($errors !== []) {
            throw new HttpException(422, 'Invalid request parameters.', $errors);
        }

        $this->validateLogic($parameters);
        return $this->execute($parameters);
    }

    protected function input(HttpRequest $request): array
    {
        return $request->body();
    }

    /** @return array<string, Parameter> */
    abstract protected function rules(): array;

    protected function validateLogic(array $parameters): void
    {
    }

    abstract protected function execute(array $parameters): mixed;
}
