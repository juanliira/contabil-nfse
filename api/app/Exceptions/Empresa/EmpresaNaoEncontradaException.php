<?php

declare(strict_types=1);

namespace App\Exceptions\Empresa;

use App\Exceptions\NotFoundException;

class EmpresaNaoEncontradaException extends NotFoundException
{
    public function __construct()
    {
        parent::__construct('Empresa não encontrada.', 'EMPRESA_NAO_ENCONTRADA');
    }
}
