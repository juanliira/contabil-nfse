<?php

declare(strict_types=1);

namespace App\Enums\Usuario;

/**
 * Lado do usuário na conta (ESPECIFICACAO §2). Fixado na criação: um usuário do
 * escritório nunca vira cliente nem o contrário.
 */
enum TipoUsuarioEnum: string
{
    case ESCRITORIO = 'escritorio';
    case CLIENTE = 'cliente';

    /** Verificação em duas etapas obrigatória (ESPECIFICACAO §4.1). */
    public function exigeDuasEtapas(): bool
    {
        return $this === self::ESCRITORIO && config('seguranca.duas_etapas_ativa', true);
    }

    /**
     * @return list<string>
     */
    public static function valores(): array
    {
        return array_map(fn (self $case): string => $case->value, self::cases());
    }
}
