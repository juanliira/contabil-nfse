<?php

declare(strict_types=1);

namespace App\Exceptions\Auth;

use App\Exceptions\BusinessException;

class OperacaoDuasEtapasNaoPermitidaException extends BusinessException
{
    public function __construct(string $mensagem)
    {
        parent::__construct($mensagem, 'OPERACAO_DUAS_ETAPAS_NAO_PERMITIDA');
    }
}
