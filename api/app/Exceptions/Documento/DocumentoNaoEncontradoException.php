<?php

declare(strict_types=1);

namespace App\Exceptions\Documento;

use App\Exceptions\NotFoundException;

class DocumentoNaoEncontradoException extends NotFoundException
{
    public function __construct()
    {
        parent::__construct('Documento não encontrado.', 'DOCUMENTO_NAO_ENCONTRADO');
    }
}
