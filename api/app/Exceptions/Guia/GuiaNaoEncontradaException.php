<?php

declare(strict_types=1);

namespace App\Exceptions\Guia;

use App\Exceptions\NotFoundException;

class GuiaNaoEncontradaException extends NotFoundException
{
    public function __construct()
    {
        parent::__construct('Guia não encontrada.', 'GUIA_NAO_ENCONTRADA');
    }
}
