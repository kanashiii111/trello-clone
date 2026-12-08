<?php

declare(strict_types=1);

use App\Http\Controllers\FrontendController;

$frontend = new FrontendController();

return [
    '/api/notes' => ['POST' => $frontend->createNote(...)],
];
