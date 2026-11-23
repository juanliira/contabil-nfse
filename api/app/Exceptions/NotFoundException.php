<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Response;
use Throwable;

class NotFoundException extends Exception
{
    private string $internalErrorCode;

    public function __construct(
        string $message = '',
        string $internalErrorCode = 'NAO_ENCONTRADO',
        int $code = Response::HTTP_NOT_FOUND,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);

        $this->internalErrorCode = $internalErrorCode;
    }

    public function getInternalErrorCode(): string
    {
        return $this->internalErrorCode;
    }

    public function getStatusCode(): int
    {
        return $this->getCode();
    }
}
