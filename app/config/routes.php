<?php

declare(strict_types=1);

use App\Http\Controllers\FrontendController;
use App\Http\Controllers\WorkspaceController;
use App\Http\HttpRequest;

$frontend = new FrontendController();
$workspace = new WorkspaceController();

return [
    '/api/notes' => ['POST' => $frontend->createNote(...)],
    '/api/auth/register' => ['POST' => $frontend->register(...)],
    '/api/auth/login' => ['POST' => $frontend->login(...)],
    '/api/auth/logout' => ['POST' => $frontend->logout(...)],
    '/api/auth/me' => ['GET' => $frontend->currentUser(...)],
    '/api/frontend/boards' => ['GET' => $workspace->boards(...)],
    '/api/frontend/create-board' => ['POST' => $workspace->createBoard(...)],
    '/api/frontend/edit-board' => ['POST' => $workspace->editBoard(...)],
    '/api/frontend/delete-board' => ['POST' => $workspace->deleteBoard(...)],
    '/api/frontend/board-columns' => ['GET' => $workspace->columns(...), 'POST' => $workspace->columns(...)],
    '/api/frontend/create-board-column' => ['POST' => $workspace->createColumn(...)],
    '/api/frontend/edit-board-column' => ['POST' => $workspace->editColumn(...)],
    '/api/frontend/delete-board-column' => ['POST' => $workspace->deleteColumn(...)],
    '/api/frontend/new-ordinal-positions' => ['POST' => $workspace->reorderColumns(...)],
    '/api/frontend/move-board-column-left' => ['POST' => static fn (HttpRequest $request) => $workspace->moveColumn($request, -1)],
    '/api/frontend/move-board-column-right' => ['POST' => static fn (HttpRequest $request) => $workspace->moveColumn($request, 1)],
    '/api/frontend/board-cards' => ['GET' => $workspace->cards(...), 'POST' => $workspace->cards(...)],
    '/api/frontend/create-card' => ['POST' => $workspace->createCard(...)],
    '/api/frontend/edit-card' => ['POST' => $workspace->editCard(...)],
    '/api/frontend/delete-card' => ['POST' => $workspace->deleteCard(...)],
    '/api/frontend/move-card' => ['POST' => $workspace->moveCard(...)],
];
