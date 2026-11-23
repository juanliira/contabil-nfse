<?php

declare(strict_types=1);

namespace App\Exceptions\Certificado;

use App\Exceptions\BusinessException;

class CertificadoInvalidoException extends BusinessException
{
    public function __construct(string $mensagem)
    {
        parent::__construct($mensagem, 'CERTIFICADO_INVALIDO');
    }
}
