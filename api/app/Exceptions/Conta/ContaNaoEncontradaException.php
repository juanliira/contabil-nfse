<?php

declare(strict_types=1);

namespace App\Exceptions\Conta;

use App\Exceptions\NotFoundException;

class ContaNaoEncontradaException extends NotFoundException
{
    public function __construct()
    {
        parent::__construct('Conta não encontrada.', 'CONTA_NAO_ENCONTRADA');
    }
}
