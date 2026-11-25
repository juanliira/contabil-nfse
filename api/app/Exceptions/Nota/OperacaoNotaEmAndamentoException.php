<?php

declare(strict_types=1);

namespace App\Exceptions\Nota;

use App\Exceptions\BusinessException;

class OperacaoNotaEmAndamentoException extends BusinessException
{
    public function __construct(string $mensagem = 'Já existe uma operação em andamento nesta nota. Aguarde alguns segundos.')
    {
        parent::__construct($mensagem, 'OPERACAO_NOTA_EM_ANDAMENTO', 409);
    }
}
