<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Auth\Auth;
use App\Models\User;

final class LoginRequest extends CredentialsRequest
{
    protected function execute(array $parameters): User
    {
        return Auth::login($parameters['email'], $parameters['password']);
    }
}
