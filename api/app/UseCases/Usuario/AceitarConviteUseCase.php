<?php

declare(strict_types=1);

namespace App\UseCases\Usuario;

use App\Enums\Auth\TipoTokenJwtEnum;
use App\Exceptions\Auth\TokenJwtExpiradoException;
use App\Exceptions\Auth\TokenJwtInvalidoException;
use App\Exceptions\Usuario\ConviteInvalidoException;
use App\Models\User;
use App\Services\Auth\Contracts\JwtServiceInterface;
use App\Services\Legal\Contracts\AceiteLegalServiceInterface;
use App\Services\Usuario\Contracts\UsuarioServiceInterface;
use Illuminate\Support\Facades\DB;

readonly class AceitarConviteUseCase
{
    public function __construct(
        private JwtServiceInterface $jwtService,
        private UsuarioServiceInterface $usuarioService,
        private AceiteLegalServiceInterface $aceiteLegalService,
    ) {}

    /**
     * @throws TokenJwtExpiradoException
     * @throws TokenJwtInvalidoException
     * @throws ConviteInvalidoException
     */
    public function executar(#[\SensitiveParameter] string $token, #[\SensitiveParameter] string $senha, ?string $nome): User
    {
        $claims = $this->claimsDoConvite($token);

        $usuario = DB::transaction(function () use ($claims, $senha, $nome): User {
            $usuario = $this->usuarioService->aceitarConvite(
                usuarioId: (int) $claims['sub'],
                contaId: (int) $claims['conta_id'],
                senha: $senha,
                nome: $nome,
            );
            $this->aceiteLegalService->registrar($usuario);

            return $usuario;
        });

        $this->jwtService->invalidar($claims);

        return $usuario;
    }

    /**
     * Valida o token sem consumi-lo (tela de aceite mostra nome/e-mail antes).
     *
     * @return array<string, mixed>
     *
     * @throws TokenJwtExpiradoException
     * @throws TokenJwtInvalidoException
     */
    public function claimsDoConvite(#[\SensitiveParameter] string $token): array
    {
        $claims = $this->jwtService->decodificar($token);

        if (($claims['tipo'] ?? null) !== TipoTokenJwtEnum::CONVITE->value || !isset($claims['conta_id'])) {
            throw new TokenJwtInvalidoException;
        }

        return $claims;
    }
}
