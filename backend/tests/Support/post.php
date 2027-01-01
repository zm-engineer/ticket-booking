<?php

// Sends one POST request to the application in its own process and prints the status code.
// Usage: php tests/Support/post.php <path> [json body] [idempotency key]

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';

$request = Request::create($argv[1], 'POST', server: [
    'HTTP_ACCEPT' => 'application/json',
    'CONTENT_TYPE' => 'application/json',
    'HTTP_IDEMPOTENCY_KEY' => $argv[3] ?? '',
], content: $argv[2] ?? '{}');

echo $app->make(Kernel::class)->handle($request)->getStatusCode();
