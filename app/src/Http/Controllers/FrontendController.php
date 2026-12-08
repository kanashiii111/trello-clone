<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\HttpRequest;
use App\Http\JsonResponse;
use App\Http\Requests\CreateNoteRequest;

final class FrontendController extends Controller
{
    public function createNote(HttpRequest $request): JsonResponse
    {
        $id = (new CreateNoteRequest())->run($request);

        return $this->json(['id' => $id], 201);
    }
}
