<?php

declare(strict_types=1);

namespace App\Exceptions\Empresa;

use App\Exceptions\NotFoundException;

/** Atividade ou texto que não existe ou é de outra empresa: mesma resposta (não vaza existência). */
class RegistroDaEmpresaNaoEncontradoException extends NotFoundException
{
    public function __construct(string $oque)
    {
        parent::__construct("{$oque} não encontrado.", 'REGISTRO_NAO_ENCONTRADO');
    }
}
