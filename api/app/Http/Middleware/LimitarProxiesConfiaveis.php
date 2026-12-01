<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;

final class LimitarProxiesConfiaveis extends TrustProxies
{
    protected $headers = Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO;

    protected function setTrustedProxyIpAddresses(Request $request): void
    {
        $proxies = config('seguranca.proxies_confiaveis');
        if (self::listaValida($proxies, somenteIps: app()->isProduction())) {
            $request::setTrustedProxies($proxies, $this->headers);
        }
    }

    public static function listaValida(array $proxies, bool $somenteIps = false): bool
    {
        if ($proxies === []) {
            return false;
        }

        foreach ($proxies as $proxy) {
            [$ip, $prefixo] = array_pad(explode('/', $proxy, 2), 2, null);
            if (!filter_var($ip, FILTER_VALIDATE_IP) || ($somenteIps && $prefixo !== null)) {
                return false;
            }
            $maximo = str_contains($ip, ':') ? 128 : 32;
            if ($prefixo !== null && (!ctype_digit($prefixo) || (int) $prefixo < 1 || (int) $prefixo > $maximo)) {
                return false;
            }
        }

        return true;
    }
}
