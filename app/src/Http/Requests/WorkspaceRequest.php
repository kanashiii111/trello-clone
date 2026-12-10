<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\HttpRequest;
use Closure;

final class WorkspaceRequest extends ActionRequest
{
    public function __construct(
        private readonly array $parameters,
        private readonly Closure $action,
    ) {
    }

    protected function input(HttpRequest $request): array
    {
        return $request->method === 'GET' ? $request->query : $request->jsonBody();
    }

    protected function rules(): array
    {
        return $this->parameters;
    }

    protected function execute(array $parameters): mixed
    {
        return ($this->action)($parameters);
    }
}
