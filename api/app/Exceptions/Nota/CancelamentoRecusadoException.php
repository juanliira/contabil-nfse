<?php

declare(strict_types=1);

namespace App\Exceptions\Nota;

use App\Exceptions\BusinessException;

/** A Sefin recusou o cancelamento (ex.: prazo vencido, regra do município). A nota segue autorizada. */
class CancelamentoRecusadoException extends BusinessException
{
    public function __construct(string $motivoSefin)
    {
        parent::__construct("A Sefin recusou o cancelamento: {$motivoSefin} A nota continua autorizada.", 'CANCELAMENTO_RECUSADO');
    }
}
