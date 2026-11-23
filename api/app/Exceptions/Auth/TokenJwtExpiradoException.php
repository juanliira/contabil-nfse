<?php

namespace App\Exceptions\Auth;

use Exception;
use Throwable;

class TokenJwtExpiradoException extends Exception
{
    public function __construct(
        string $message = 'Token expirado.',
        int $code = 0,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }

    public function getStatusCode(): int
    {
        return 422;
    }

    public function getInternalErrorCode(): string
    {
        return 'TOKEN_EXPIRADO';
    }
}
