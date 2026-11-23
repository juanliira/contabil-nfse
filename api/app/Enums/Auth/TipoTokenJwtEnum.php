<?php

declare(strict_types=1);

namespace App\Enums\Auth;

enum TipoTokenJwtEnum: string
{
    case CONVITE = 'convite';
    case VERIFICACAO_EMAIL = 'verificacao_email';
    case REDEFINICAO_SENHA = 'redefinicao_senha';
    case DESATIVAR_AVISOS = 'desativar_avisos';
}
