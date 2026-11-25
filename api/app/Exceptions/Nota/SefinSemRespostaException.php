<?php

declare(strict_types=1);

namespace App\Exceptions\Nota;

use App\Exceptions\BusinessException;

class SefinSemRespostaException extends BusinessException
{
    public function __construct()
    {
        parent::__construct('O cancelamento está aguardando confirmação da Sefin. Acompanhe nesta nota.', 'SEFIN_SEM_RESPOSTA', 503);
    }
}
