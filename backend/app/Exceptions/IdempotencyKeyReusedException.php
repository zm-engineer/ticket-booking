<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** Laravel turns this exception into a 422 Unprocessable Entity response. */
class IdempotencyKeyReusedException extends UnprocessableEntityHttpException
{
    public function __construct()
    {
        parent::__construct('This idempotency key was already used for a different purchase.');
    }
}
