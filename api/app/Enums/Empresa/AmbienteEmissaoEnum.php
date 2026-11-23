<?php

declare(strict_types=1);

namespace App\Enums\Empresa;

/** Ambiente da Sefin Nacional usado pela empresa (ESPECIFICACAO M2). */
enum AmbienteEmissaoEnum: string
{
    case PRODUCAO_RESTRITA = 'producao_restrita';
    case PRODUCAO = 'producao';

    public function rotulo(): string
    {
        return match ($this) {
            self::PRODUCAO_RESTRITA => 'Produção restrita (testes)',
            self::PRODUCAO => 'Produção',
        };
    }
}
