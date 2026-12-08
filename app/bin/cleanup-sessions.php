<?php

declare(strict_types=1);

use App\Session\Session;

require __DIR__ . '/../vendor/autoload.php';

$deleted = Session::handler()->gc(0);
fwrite(STDOUT, "Expired sessions removed: $deleted\n");
