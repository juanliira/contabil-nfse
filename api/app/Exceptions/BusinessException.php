<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Response;
use Throwable;

class BusinessException extends Exception
{
    private string $internalErrorCode;

    public function __construct(
        string $message = '',
        string $internalErrorCode = 'REGRA_NEGOCIO_VIOLADA',
        int $code = Response::HTTP_UNPROCESSABLE_ENTITY,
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
