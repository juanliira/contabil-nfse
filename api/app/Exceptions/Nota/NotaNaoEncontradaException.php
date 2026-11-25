<?php

declare(strict_types=1);

namespace App\Exceptions\Nota;

use App\Exceptions\NotFoundException;

class NotaNaoEncontradaException extends NotFoundException
{
    public function __construct()
    {
        parent::__construct('Nota não encontrada.', 'NOTA_NAO_ENCONTRADA');
    }
}
