<?php

declare(strict_types=1);

namespace App\Exceptions\Nota;

use App\Exceptions\BusinessException;

class DanfseIndisponivelException extends BusinessException
{
    public function __construct()
    {
        parent::__construct('O PDF da nota não pôde ser gerado agora. A nota está autorizada; tente baixar o PDF em instantes.', 'DANFSE_INDISPONIVEL', 503);
    }
}
