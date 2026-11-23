<?php

declare(strict_types=1);

namespace App\Exceptions\Empresa;

use App\Exceptions\BusinessException;
use Illuminate\Http\Response;

class ConsultaCnpjIndisponivelException extends BusinessException
{
    public function __construct()
    {
        parent::__construct('A consulta de CNPJ está fora do ar. Preencha os dados à mão.', 'CONSULTA_CNPJ_INDISPONIVEL', Response::HTTP_SERVICE_UNAVAILABLE);
    }
}
