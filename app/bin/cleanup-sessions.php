<?php

declare(strict_types=1);

use App\Session\SessionCleanup;

require __DIR__ . '/../vendor/autoload.php';

$deleted = SessionCleanup::run();
fwrite(STDOUT, "Expired sessions removed: $deleted\n");
