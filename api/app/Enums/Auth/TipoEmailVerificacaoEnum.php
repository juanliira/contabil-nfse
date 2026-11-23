<?php

declare(strict_types=1);

namespace App\Enums\Auth;

enum TipoEmailVerificacaoEnum: string
{
    case BOAS_VINDAS = 'boas_vindas';
    case REENVIO = 'reenvio';
}
