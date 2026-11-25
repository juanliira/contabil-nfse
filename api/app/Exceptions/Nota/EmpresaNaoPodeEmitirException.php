<?php

declare(strict_types=1);

namespace App\Exceptions\Nota;

use App\Exceptions\BusinessException;

/** RN1: falta configuração. A mensagem diz o que falta. */
class EmpresaNaoPodeEmitirException extends BusinessException
{
    /** @param  list<string>  $pendencias */
    public function __construct(array $pendencias)
    {
        parent::__construct('A empresa ainda não pode emitir: '.implode(' ', $pendencias), 'EMPRESA_NAO_PODE_EMITIR');
    }
}
