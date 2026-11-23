<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Exceptions\Auth\TokenJwtExpiradoException;
use App\Exceptions\Auth\TokenJwtInvalidoException;
use App\Services\Auth\Contracts\JwtServiceInterface;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

readonly class JwtService implements JwtServiceInterface
{
    public function emitir(array $claims, ?int $expiracaoHoras = null): string
    {
        $agora = time();
        $expiracao = $expiracaoHoras ?? config('jwt.default_expiration_hours');

        $payload = array_merge($claims, [
            'jti' => Str::uuid()->toString(),
            'iat' => $agora,
            'exp' => $agora + ($expiracao * 3600),
        ]);

        return JWT::encode(
            payload: $payload,
            key: config('jwt.secret'),
            alg: config('jwt.algorithm'),
        );
    }

    public function decodificar(#[\SensitiveParameter] string $token): array
    {
        try {
            $decoded = JWT::decode(
                jwt: $token,
                keyOrKeyArray: new Key(config('jwt.secret'), config('jwt.algorithm')),
            );
        } catch (ExpiredException) {
            throw new TokenJwtExpiradoException;
        } catch (Throwable) {
            throw new TokenJwtInvalidoException;
        }

        $claims = (array) $decoded;

        if ($this->estaInvalidado($claims)) {
            throw new TokenJwtInvalidoException;
        }

        return $claims;
    }

    public function invalidar(array $claims): void
    {
        $jti = $claims['jti'] ?? null;
        $exp = $claims['exp'] ?? null;

        if ($jti === null || $exp === null) {
            throw new TokenJwtInvalidoException;
        }

        $ttl = max(0, (int) $exp - time());

        Cache::put("jwt_blocklist:{$jti}", true, $ttl);
    }

    public function estaInvalidado(array $claims): bool
    {
        $jti = $claims['jti'] ?? null;

        if ($jti === null) {
            return true;
        }

        return Cache::has("jwt_blocklist:{$jti}");
    }
}
