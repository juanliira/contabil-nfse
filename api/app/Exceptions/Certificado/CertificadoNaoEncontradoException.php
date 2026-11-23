<?php

declare(strict_types=1);

namespace App\Exceptions\Certificado;

use App\Exceptions\NotFoundException;

class CertificadoNaoEncontradoException extends NotFoundException
{
    public function __construct()
    {
        parent::__construct('A empresa ainda não tem certificado.', 'CERTIFICADO_NAO_ENCONTRADO');
    }
}
