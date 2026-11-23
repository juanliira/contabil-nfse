<?php

declare(strict_types=1);

namespace App\Exceptions\Usuario;

use App\Exceptions\BusinessException;

class EmailEmUsoException extends BusinessException
{
    public function __construct()
    {
        parent::__construct('Este e-mail já está cadastrado.', 'EMAIL_EM_USO');
    }
}
