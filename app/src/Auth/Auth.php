<?php

declare(strict_types=1);

namespace App\Auth;

use App\Database;
use App\Http\HttpException;
use App\Models\User;
use App\Session\Session;
use Illuminate\Database\QueryException;
use RuntimeException;

final class Auth
{
    // Used to perform the same password check when the email is unknown.
    private const DUMMY_HASH = '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    public static function register(string $name, string $email, string $password): User
    {
        Database::boot();

        try {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() !== '23505') {
                throw $exception;
            }
            throw new HttpException(409, 'Unable to register with this email.');
        }

        self::signIn($user);
        return $user;
    }

    public static function login(string $email, string $password): User
    {
        Database::boot();
        $user = User::query()->where('email', $email)->first();
        $hash = $user?->password_hash ?? self::DUMMY_HASH;

        if (!password_verify($password, $hash) || $user === null) {
            throw new HttpException(401, 'Invalid email or password.');
        }

        self::signIn($user);
        return $user;
    }

    public static function currentUser(): ?User
    {
        if (!Session::hasCookie() && session_status() !== PHP_SESSION_ACTIVE) {
            return null;
        }

        Session::start();
        $id = $_SESSION['user_id'] ?? null;
        return is_int($id) ? User::query()->find($id) : null;
    }

    public static function requireUser(): User
    {
        return self::currentUser() ?? throw new HttpException(401, 'Authentication required.');
    }

    public static function logout(): void
    {
        if (Session::hasCookie() || session_status() === PHP_SESSION_ACTIVE) {
            Session::destroy();
        }
    }

    private static function signIn(User $user): void
    {
        Session::start();
        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Cannot rotate the session ID.');
        }
        $_SESSION = ['user_id' => (int) $user->getKey()];
        if (!session_write_close()) {
            throw new RuntimeException('Cannot store the authenticated session.');
        }
    }
}
