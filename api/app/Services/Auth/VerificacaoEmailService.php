<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Enums\Auth\TipoEmailVerificacaoEnum;
use App\Enums\Auth\TipoTokenJwtEnum;
use App\Exceptions\Auth\TokenJwtExpiradoException;
use App\Exceptions\Auth\TokenJwtInvalidoException;
use App\Exceptions\Auth\TokenVerificacaoInvalidoException;
use App\Exceptions\Usuario\UsuarioNaoEncontradoException;
use App\Mail\VerificacaoEmailMail;
use App\Models\User;
use App\Repositories\User\Contracts\UserRepositoryInterface;
use App\Services\Auth\Contracts\JwtServiceInterface;
use App\Services\Auth\Contracts\VerificacaoEmailServiceInterface;
use Illuminate\Support\Facades\Mail;

readonly class VerificacaoEmailService implements VerificacaoEmailServiceInterface
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private JwtServiceInterface $jwtService,
    ) {}

    public function enviarToken(User $usuario, TipoEmailVerificacaoEnum $tipo = TipoEmailVerificacaoEnum::BOAS_VINDAS): void
    {
        $expiracaoMinutos = (int) config('auth.verification.expire', 60);

        $token = $this->jwtService->emitir(
            claims: [
                'sub' => $usuario->id,
                'email' => $usuario->email,
                'tipo' => TipoTokenJwtEnum::VERIFICACAO_EMAIL->value,
            ],
            expiracaoHoras: (int) ceil($expiracaoMinutos / 60),
        );

        Mail::to($usuario->email)->queue(new VerificacaoEmailMail(
            nomeUsuario: $usuario->name,
            token: $token,
            tipo: $tipo,
        ));
    }

    public function verificar(#[\SensitiveParameter] string $token): void
    {
        try {
            $claims = $this->jwtService->decodificar($token);
        } catch (TokenJwtExpiradoException|TokenJwtInvalidoException) {
            throw new TokenVerificacaoInvalidoException;
        }

        if (($claims['tipo'] ?? null) !== TipoTokenJwtEnum::VERIFICACAO_EMAIL->value) {
            throw new TokenVerificacaoInvalidoException;
        }

        try {
            $usuario = $this->userRepository->buscarPorIdGlobal((int) $claims['sub']);
        } catch (UsuarioNaoEncontradoException) {
            throw new TokenVerificacaoInvalidoException;
        }

        $this->userRepository->confirmarVerificacaoEmail($usuario);
        $this->jwtService->invalidar($claims);
    }
}
