<?php

declare(strict_types=1);

namespace App\Exceptions\Auth;

use App\Exceptions\BusinessException;
use Illuminate\Http\Response;

class CredenciaisInvalidasException extends BusinessException
{
    public function __construct()
    {
        // Mesmo texto para e-mail inexistente e senha errada: não revela quem tem conta.
        parent::__construct('E-mail ou senha inválidos.', 'NAO_AUTORIZADO', Response::HTTP_UNAUTHORIZED);
    }
}
