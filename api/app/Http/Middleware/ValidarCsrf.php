<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * CSRF do Laravel com cookie de nome próprio. Outro sistema no mesmo domínio
 * (`.exemplo.com.br`), grava o seu `XSRF-TOKEN` para todos os subdomínios: com o
 * mesmo nome, o navegador mandaria os dois e o login falharia com 419 ao acaso.
 */
final class ValidarCsrf extends ValidateCsrfToken
{
    public const string COOKIE = 'contabil-xsrf';

    protected function newCookie($request, $config)
    {
        return new Cookie(
            self::COOKIE,
            $request->session()->token(),
            $this->availableAt(60 * $config['lifetime']),
            $config['path'],
            $config['domain'],
            $config['secure'],
            false,
            false,
            $config['same_site'] ?? null,
            $config['partitioned'] ?? false,
        );
    }

    public static function serialized()
    {
        return EncryptCookies::serialized(self::COOKIE);
    }
}
