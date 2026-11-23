<?php

declare(strict_types=1);

namespace App\Exceptions\Certificado;

use App\Exceptions\BusinessException;
use Illuminate\Http\Response;

class LimiteRevelacaoCertificadoException extends BusinessException
{
    public function __construct(int $minutos)
    {
        parent::__construct("Limite de acessos ao certificado atingido. Tente de novo em {$minutos} minutos.", 'LIMITE_REVELACAO_CERTIFICADO', Response::HTTP_TOO_MANY_REQUESTS);
    }
}
