<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/** Laravel turns this exception into a 409 Conflict response. */
class SeatUnavailableException extends ConflictHttpException
{
    public function __construct()
    {
        parent::__construct('This seat is not available.');
    }
}
