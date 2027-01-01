<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/** Laravel turns this exception into a 409 Conflict response. */
class HoldNotActiveException extends ConflictHttpException
{
    public function __construct()
    {
        parent::__construct('The hold does not exist or has expired.');
    }
}
