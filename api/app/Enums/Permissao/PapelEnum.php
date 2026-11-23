<?php

declare(strict_types=1);

namespace App\Enums\Permissao;

use App\Enums\Usuario\TipoUsuarioEnum;

/**
 * Papéis fixos do MVP (ESPECIFICACAO §3). O papel é a semente das permissões.
 */
enum PapelEnum: string
{
    case DONO = 'dono';
    case EQUIPE = 'equipe';
    case CLIENTE = 'cliente';

    public function rotulo(): string
    {
        return match ($this) {
            self::DONO => 'Dono do escritório',
            self::EQUIPE => 'Equipe do escritório',
            self::CLIENTE => 'Cliente',
        };
    }

    public function tipoUsuario(): TipoUsuarioEnum
    {
        return $this === self::CLIENTE ? TipoUsuarioEnum::CLIENTE : TipoUsuarioEnum::ESCRITORIO;
    }

    /**
     * Papéis que podem ser atribuídos por convite. Dono é único por conta e só
     * existe pelo cadastro.
     *
     * @return list<string>
     */
    public static function atribuiveis(): array
    {
        return [self::EQUIPE->value, self::CLIENTE->value];
    }

    /**
     * @return list<string>
     */
    public static function valores(): array
    {
        return array_map(fn (self $case): string => $case->value, self::cases());
    }
}
