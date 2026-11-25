<?php

declare(strict_types=1);

namespace App\Exceptions\Nota;

use App\Exceptions\BusinessException;

class DadosNotaInvalidosException extends BusinessException
{
    public function __construct(string $mensagem)
    {
        parent::__construct($mensagem, 'DADOS_NOTA_INVALIDOS');
    }
}
