<?php

declare(strict_types=1);

namespace App\Enums\Guia;

/** Categorias de documento da empresa (ESPECIFICACAO M7, §7.5). */
enum CategoriaDocumentoEnum: string
{
    case CARTAO_CNPJ = 'cartao_cnpj';
    case CONTRATO_SOCIAL = 'contrato_social';
    case ALVARA = 'alvara';
    case TERMO_REGIME = 'termo_regime';
    case CONTRATO_ESCRITORIO = 'contrato_escritorio';
    case PRO_LABORE = 'pro_labore';
    case OUTROS = 'outros';

    public function rotulo(): string
    {
        return match ($this) {
            self::CARTAO_CNPJ => 'Cartão CNPJ',
            self::CONTRATO_SOCIAL => 'Contrato social',
            self::ALVARA => 'Alvará',
            self::TERMO_REGIME => 'Termo de opção pelo Simples',
            self::CONTRATO_ESCRITORIO => 'Contrato com o escritório',
            self::PRO_LABORE => 'Recibo de pró-labore',
            self::OUTROS => 'Outros',
        };
    }

    /** @return list<string> */
    public static function valores(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }
}
