<?php

declare(strict_types=1);

namespace App\Exceptions\Usuario;

use App\Exceptions\BusinessException;
use Illuminate\Http\Response;

class UsuarioInativoException extends BusinessException
{
    public function __construct()
    {
        parent::__construct('Seu acesso está desativado. Fale com o escritório.', 'USUARIO_INATIVO', Response::HTTP_FORBIDDEN);
    }
}
