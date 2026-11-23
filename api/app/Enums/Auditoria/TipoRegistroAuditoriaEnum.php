<?php

declare(strict_types=1);

namespace App\Enums\Auditoria;

use App\Enums\Permissao\PapelEnum;
use App\Enums\Usuario\StatusUsuarioEnum;
use App\Models\Conta;
use App\Models\User;

/** O que é auditado e como cada tipo aparece no log (ESPECIFICACAO §4.1). */
enum TipoRegistroAuditoriaEnum: string
{
    case CONTA = 'conta';
    case USUARIO = 'usuario';

    public function rotulo(): string
    {
        return match ($this) {
            self::CONTA => 'Escritório',
            self::USUARIO => 'Usuário',
        };
    }

    /** @return class-string */
    public function classe(): string
    {
        return match ($this) {
            self::CONTA => Conta::class,
            self::USUARIO => User::class,
        };
    }

    public static function daClasse(string $classe): ?self
    {
        foreach (self::cases() as $tipo) {
            if ($tipo->classe() === $classe) {
                return $tipo;
            }
        }

        return null;
    }

    /**
     * Enum que traduz o valor de um campo deste tipo, quando houver.
     *
     * @return class-string<\BackedEnum>|null
     */
    public function enumDoCampo(string $campo): ?string
    {
        return match ([$this, $campo]) {
            [self::USUARIO, 'papel'] => PapelEnum::class,
            [self::USUARIO, 'status'] => StatusUsuarioEnum::class,
            default => null,
        };
    }
}
