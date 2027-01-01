<?php

// Sends one POST request to the application in its own process and prints the status code.
// Usage: php tests/Support/post.php /api/seats/1/hold

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';

$request = Request::create($argv[1], 'POST', server: ['HTTP_ACCEPT' => 'application/json']);

echo $app->make(Kernel::class)->handle($request)->getStatusCode();
