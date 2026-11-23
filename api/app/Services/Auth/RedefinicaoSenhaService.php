<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Enums\Auth\TipoTokenJwtEnum;
use App\Exceptions\Auth\TokenJwtExpiradoException;
use App\Exceptions\Auth\TokenJwtInvalidoException;
use App\Exceptions\Auth\TokenRedefinicaoSenhaInvalidoException;
use App\Exceptions\Usuario\UsuarioNaoEncontradoException;
use App\Mail\RedefinirSenhaMail;
use App\Repositories\User\Contracts\UserRepositoryInterface;
use App\Services\Auth\Contracts\JwtServiceInterface;
use App\Services\Auth\Contracts\RedefinicaoSenhaServiceInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

readonly class RedefinicaoSenhaService implements RedefinicaoSenhaServiceInterface
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private JwtServiceInterface $jwtService,
    ) {}

    public function enviarLink(string $email): void
    {
        $usuario = $this->userRepository->buscarPorEmail($email);

        // Convidado ainda não tem senha: o caminho dele é aceitar o convite.
        if ($usuario === null || !$usuario->estaAtivo()) {
            return;
        }

        $expiracaoMinutos = (int) config('auth.passwords.users.expire', 60);

        $token = $this->jwtService->emitir(
            claims: [
                'sub' => $usuario->id,
                'email' => $usuario->email,
                'tipo' => TipoTokenJwtEnum::REDEFINICAO_SENHA->value,
            ],
            expiracaoHoras: (int) ceil($expiracaoMinutos / 60),
        );

        Mail::to($usuario->email)->queue(new RedefinirSenhaMail(
            nomeUsuario: $usuario->name,
            token: $token,
        ));
    }

    public function redefinir(#[\SensitiveParameter] string $token, #[\SensitiveParameter] string $novaSenha): void
    {
        try {
            $claims = $this->jwtService->decodificar($token);
        } catch (TokenJwtExpiradoException|TokenJwtInvalidoException) {
            throw new TokenRedefinicaoSenhaInvalidoException;
        }

        if (($claims['tipo'] ?? null) !== TipoTokenJwtEnum::REDEFINICAO_SENHA->value) {
            throw new TokenRedefinicaoSenhaInvalidoException;
        }

        try {
            $usuario = $this->userRepository->buscarPorIdGlobal((int) $claims['sub']);
        } catch (UsuarioNaoEncontradoException) {
            throw new TokenRedefinicaoSenhaInvalidoException;
        }

        $this->userRepository->atualizarSenha($usuario, $novaSenha);
        // Troca de senha derruba tokens de API e sessões abertas em outros aparelhos: se a
        // senha antiga vazou, quem entrou com ela sai na hora.
        $usuario->tokens()->delete();
        DB::table(config('session.table', 'sessions'))->where('user_id', $usuario->id)->delete();
        $this->jwtService->invalidar($claims);
    }
}
