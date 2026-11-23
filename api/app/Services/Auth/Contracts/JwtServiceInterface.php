<?php

declare(strict_types=1);

namespace App\Services\Auth\Contracts;

use App\Exceptions\Auth\TokenJwtExpiradoException;
use App\Exceptions\Auth\TokenJwtInvalidoException;

interface JwtServiceInterface
{
    /**
     * Emite um JWT com claims customizados.
     *
     * @param  array<string, mixed>  $claims
     * @param  int|null  $expiracaoHoras  (null usa o default da config)
     * @return string Token JWT codificado
     */
    public function emitir(array $claims, ?int $expiracaoHoras = null): string;

    /**
     * Decodifica e valida um JWT, retornando os claims.
     *
     * @param  string  $token  Token JWT codificado
     * @return array<string, mixed>
     *
     * @throws TokenJwtInvalidoException
     * @throws TokenJwtExpiradoException
     */
    public function decodificar(#[\SensitiveParameter] string $token): array;

    /**
     * Adiciona o jti do token na blocklist do cache até o token expirar naturalmente.
     *
     * @param  array<string, mixed>  $claims  Claims já decodificados (deve conter 'jti' e 'exp')
     *
     * @throws TokenJwtInvalidoException se os claims não contiverem jti/exp
     */
    public function invalidar(array $claims): void;

    /**
     * Retorna true se o jti do token já consta na blocklist (ou se jti está ausente).
     *
     * @param  array<string, mixed>  $claims  Claims já decodificados
     */
    public function estaInvalidado(array $claims): bool;
}
