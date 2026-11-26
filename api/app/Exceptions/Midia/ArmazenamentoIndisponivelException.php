<?php

declare(strict_types=1);

namespace App\Exceptions\Midia;

use App\Exceptions\BusinessException;
use Symfony\Component\HttpFoundation\Response;

/** O bucket recusou a gravação: nada foi registrado no banco. */
class ArmazenamentoIndisponivelException extends BusinessException
{
    public function __construct()
    {
        parent::__construct('Não foi possível guardar o arquivo agora. Tente de novo em instantes.', 'ARMAZENAMENTO_INDISPONIVEL', Response::HTTP_SERVICE_UNAVAILABLE);
    }
}
