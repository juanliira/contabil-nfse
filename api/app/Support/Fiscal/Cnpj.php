<?php

declare(strict_types=1);

namespace App\Support\Fiscal;

/**
 * CNPJ numérico ou alfanumérico (A13): 12 caracteres [0-9A-Z] e 2 dígitos verificadores.
 * A validação dos dígitos é a do pt-br-validator (regra `cnpj`), que já segue a da Receita.
 */
final class Cnpj
{
    /** Tira máscara e espaços e passa letras para maiúscula. Nunca apaga letras (`\D` apagaria). */
    public static function limpar(mixed $valor): ?string
    {
        $limpo = strtoupper((string) preg_replace('/[^0-9A-Za-z]/', '', (string) $valor));

        return $limpo !== '' ? $limpo : null;
    }

    public static function alfanumerico(?string $cnpj): bool
    {
        return $cnpj !== null && preg_match('/[A-Z]/', $cnpj) === 1;
    }

    /** O esquema da NFS-e do ambiente aceita CNPJ com letras? (`config/nfse.php`). */
    public static function aceitoNoAmbiente(string $ambiente): bool
    {
        return (bool) config("nfse.ambientes.{$ambiente}.cnpj_alfanumerico", false);
    }
}
