<?php

declare(strict_types=1);

use App\Http\Controllers\FrontendController;

$frontend = new FrontendController();

return [
    '/api/notes' => ['POST' => $frontend->createNote(...)],
    '/api/auth/register' => ['POST' => $frontend->register(...)],
    '/api/auth/login' => ['POST' => $frontend->login(...)],
    '/api/auth/logout' => ['POST' => $frontend->logout(...)],
    '/api/auth/me' => ['GET' => $frontend->currentUser(...)],
];
