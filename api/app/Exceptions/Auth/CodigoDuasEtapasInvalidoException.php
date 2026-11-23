<?php

declare(strict_types=1);

namespace App\Exceptions\Auth;

use App\Exceptions\BusinessException;

class CodigoDuasEtapasInvalidoException extends BusinessException
{
    public function __construct(string $mensagem = 'Código inválido. Confira o aplicativo autenticador e tente de novo.')
    {
        parent::__construct($mensagem, 'CODIGO_DUAS_ETAPAS_INVALIDO');
    }
}
