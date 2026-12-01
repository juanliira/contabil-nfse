<?php

declare(strict_types=1);

namespace App\Services\Nfse;

final class ChaveAcessoNfse
{
    public const string FORMATO = '[0-9]{6}[0-9A-Z]{14}[0-9]{30}';

    public static function valida(?string $chave): bool
    {
        return $chave !== null && preg_match('/\A'.self::FORMATO.'\z/', $chave) === 1;
    }
}
