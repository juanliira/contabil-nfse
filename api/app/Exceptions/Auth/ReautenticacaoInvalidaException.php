<?php

declare(strict_types=1);

namespace App\Exceptions\Auth;

use App\Exceptions\BusinessException;

class ReautenticacaoInvalidaException extends BusinessException
{
    public function __construct()
    {
        parent::__construct('Senha ou código incorretos.', 'REAUTENTICACAO_INVALIDA');
    }
}
