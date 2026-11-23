<?php

declare(strict_types=1);

namespace App\Exceptions\Empresa;

use App\Exceptions\BusinessException;

class OperacaoEmpresaNaoPermitidaException extends BusinessException
{
    public function __construct(string $mensagem)
    {
        parent::__construct($mensagem, 'OPERACAO_EMPRESA_NAO_PERMITIDA');
    }
}
