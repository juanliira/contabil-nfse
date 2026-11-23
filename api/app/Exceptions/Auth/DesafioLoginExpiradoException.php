<?php

declare(strict_types=1);

namespace App\Exceptions\Auth;

use App\Exceptions\BusinessException;
use Illuminate\Http\Response;

class DesafioLoginExpiradoException extends BusinessException
{
    public function __construct()
    {
        parent::__construct('Entre de novo com e-mail e senha.', 'DESAFIO_LOGIN_EXPIRADO', Response::HTTP_UNAUTHORIZED);
    }
}
