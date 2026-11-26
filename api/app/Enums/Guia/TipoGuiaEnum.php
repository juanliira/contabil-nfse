<?php

declare(strict_types=1);

namespace App\Enums\Guia;

/** Tipos de guia que o escritório sobe (ESPECIFICACAO §7.5). */
enum TipoGuiaEnum: string
{
    case DAS = 'das';
    case DCTFWEB = 'dctfweb';
    case DARF = 'darf';
    case FGTS = 'fgts';
    case ISS = 'iss';
    case OUTRA = 'outra';

    public function rotulo(): string
    {
        return match ($this) {
            self::DAS => 'DAS (Simples Nacional)',
            self::DCTFWEB => 'DCTFWeb (INSS)',
            self::DARF => 'DARF',
            self::FGTS => 'FGTS Digital',
            self::ISS => 'ISS (prefeitura)',
            self::OUTRA => 'Outra',
        };
    }

    /** @return list<string> */
    public static function valores(): array
    {
        return array_map(fn (self $t) => $t->value, self::cases());
    }
}
