<?php

declare(strict_types=1);

namespace App\Exceptions\Empresa;

use App\Exceptions\BusinessException;

class CnpjEmpresaEmUsoException extends BusinessException
{
    public function __construct()
    {
        parent::__construct('Este CNPJ já está cadastrado no escritório.', 'CNPJ_EMPRESA_EM_USO');
    }
}
