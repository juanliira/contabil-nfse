<?php

declare(strict_types=1);

namespace App\Exceptions\Nota;

use App\Enums\Nota\StatusNotaEnum;
use App\Exceptions\BusinessException;

class TransicaoInvalidaException extends BusinessException
{
    public function __construct(StatusNotaEnum $de, StatusNotaEnum $para)
    {
        parent::__construct("Uma nota {$de->rotulo()} não pode passar a {$para->rotulo()}.", 'TRANSICAO_INVALIDA');
    }
}
