<?php

declare(strict_types=1);

namespace App\Exceptions\Usuario;

use App\Exceptions\NotFoundException;

class UsuarioNaoEncontradoException extends NotFoundException
{
    public function __construct()
    {
        parent::__construct('Usuário não encontrado.', 'USUARIO_NAO_ENCONTRADO');
    }
}
