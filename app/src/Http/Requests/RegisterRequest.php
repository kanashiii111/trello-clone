<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Auth\Auth;
use App\Http\HttpException;
use App\Http\Validation\Parameter;
use App\Models\User;

final class RegisterRequest extends CredentialsRequest
{
    protected function rules(): array
    {
        return parent::rules() + ['name' => Parameter::requiredText(255)];
    }

    protected function validateLogic(array $parameters): void
    {
        if (mb_strlen($parameters['password'], 'UTF-8') < 8) {
            throw new HttpException(422, 'Invalid request parameters.', [
                'password' => 'Use at least 8 characters.',
            ]);
        }
    }

    protected function execute(array $parameters): User
    {
        return Auth::register($parameters['name'], $parameters['email'], $parameters['password']);
    }
}
