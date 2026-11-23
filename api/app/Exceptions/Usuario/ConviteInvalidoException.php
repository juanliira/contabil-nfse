<?php

declare(strict_types=1);

namespace App\Exceptions\Usuario;

use App\Exceptions\BusinessException;

class ConviteInvalidoException extends BusinessException
{
    public function __construct(string $mensagem = 'Convite inválido ou já utilizado.')
    {
        parent::__construct($mensagem, 'CONVITE_INVALIDO');
    }
}
