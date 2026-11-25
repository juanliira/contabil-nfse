<?php

declare(strict_types=1);

namespace App\Integrations\Danfse;

/** Parâmetro `stc` do gerador da Receita: a tarja do PDF. */
enum SituacaoDanfseEnum: string
{
    case VALIDA = '0';
    case SUBSTITUIDA = '1';
    case CANCELADA = '2';
}
