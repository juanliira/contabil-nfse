<?php

namespace App\Exceptions\Auth;

use Exception;
use Throwable;

class TokenVerificacaoInvalidoException extends Exception
{
    public function __construct(
        string $message = 'Token de verificação inválido ou expirado.',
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
        return 'TOKEN_VERIFICACAO_INVALIDO';
    }
}
