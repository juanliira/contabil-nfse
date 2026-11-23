<?php

declare(strict_types=1);

namespace App\Exceptions\Usuario;

use App\Exceptions\BusinessException;

class OperacaoUsuarioNaoPermitidaException extends BusinessException
{
    public function __construct(string $mensagem)
    {
        parent::__construct($mensagem, 'OPERACAO_USUARIO_NAO_PERMITIDA');
    }
}
