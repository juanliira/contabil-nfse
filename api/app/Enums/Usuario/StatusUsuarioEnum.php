<?php

declare(strict_types=1);

namespace App\Enums\Usuario;

enum StatusUsuarioEnum: string
{
    case CONVIDADO = 'convidado';
    case ATIVO = 'ativo';
    case INATIVO = 'inativo';

    public function rotulo(): string
    {
        return match ($this) {
            self::CONVIDADO => 'Convidado',
            self::ATIVO => 'Ativo',
            self::INATIVO => 'Inativo',
        };
    }

    /**
     * @return list<string>
     */
    public static function valores(): array
    {
        return array_map(fn (self $case): string => $case->value, self::cases());
    }
}
