<?php

declare(strict_types=1);

namespace App\Exceptions\Midia;

use App\Exceptions\BusinessException;

class ArquivoInvalidoException extends BusinessException
{
    public function __construct(string $mensagem = 'O arquivo enviado não é uma imagem válida.')
    {
        parent::__construct($mensagem, 'ARQUIVO_INVALIDO');
    }
}
