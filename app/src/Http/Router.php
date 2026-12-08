<?php

declare(strict_types=1);

namespace App\Http;

final class Router
{
    /** @param array<string, array<string, callable(HttpRequest): JsonResponse>> $routes */
    public function __construct(private readonly array $routes)
    {
    }

    public function dispatch(HttpRequest $request): JsonResponse
    {
        $methods = $this->routes[$request->path] ?? null;
        if ($methods === null) {
            throw new HttpException(404, 'Route not found.');
        }

        $action = $methods[$request->method] ?? null;
        if ($action === null) {
            throw new HttpException(405, 'Method not allowed.', headers: [
                'Allow' => implode(', ', array_keys($methods)),
            ]);
        }

        return $action($request);
    }
}
