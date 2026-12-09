<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Auth\Auth;
use App\Http\HttpRequest;
use App\Http\JsonResponse;
use App\Http\Requests\CreateNoteRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;

final class FrontendController extends Controller
{
    public function createNote(HttpRequest $request): JsonResponse
    {
        $id = (new CreateNoteRequest())->run($request);

        return $this->json(['id' => $id], 201);
    }

    public function register(HttpRequest $request): JsonResponse
    {
        return $this->userResponse((new RegisterRequest())->run($request), 201);
    }

    public function login(HttpRequest $request): JsonResponse
    {
        return $this->userResponse((new LoginRequest())->run($request));
    }

    public function logout(HttpRequest $request): JsonResponse
    {
        $request->jsonBody();
        Auth::logout();

        return new JsonResponse(['ok' => true], headers: ['Cache-Control' => 'no-store']);
    }

    public function currentUser(HttpRequest $request): JsonResponse
    {
        return $this->userResponse(Auth::requireUser());
    }

    private function userResponse(User $user, int $status = 200): JsonResponse
    {
        return new JsonResponse(['user' => [
            'user_id' => (int) $user->getKey(),
            'email' => $user->email,
            'name' => $user->name,
        ]], $status, ['Cache-Control' => 'no-store']);
    }
}
