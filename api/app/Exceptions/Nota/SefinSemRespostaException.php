<?php

declare(strict_types=1);

namespace App\Exceptions\Nota;

use App\Exceptions\BusinessException;

class SefinSemRespostaException extends BusinessException
{
    public function __construct()
    {
        parent::__construct('A Sefin não respondeu e nada mudou na nota. Tente de novo em instantes.', 'SEFIN_SEM_RESPOSTA', 503);
    }
}
