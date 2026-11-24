<?php

declare(strict_types=1);

namespace App\Exceptions\Nfse;

use App\Exceptions\BusinessException;

/** A DPS montada não passou no XSD oficial: bug do sistema ou dado fora do formato, nunca enviada. */
class DpsInvalidaException extends BusinessException
{
    /** @param  list<string>  $erros */
    public function __construct(public readonly array $erros)
    {
        parent::__construct('A nota não passou na validação do leiaute oficial: '.implode(' | ', array_slice($erros, 0, 3)), 'DPS_INVALIDA');
    }
}
