<?php

declare(strict_types=1);

namespace App\UseCases\Usuario;

use App\Data\Usuario\ConvidarUsuarioData;
use App\Exceptions\Usuario\EmailEmUsoException;
use App\Exceptions\Usuario\OperacaoUsuarioNaoPermitidaException;
use App\Mail\ConviteUsuarioMail;
use App\Models\Conta;
use App\Models\User;
use App\Services\Usuario\Contracts\UsuarioServiceInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

readonly class ConvidarUsuarioUseCase
{
    public function __construct(
        private UsuarioServiceInterface $usuarioService,
    ) {}

    /**
     * @throws EmailEmUsoException
     * @throws OperacaoUsuarioNaoPermitidaException
     */
    public function executar(Conta $conta, User $autor, ConvidarUsuarioData $dados): User
    {
        return DB::transaction(function () use ($conta, $autor, $dados): User {
            $convidado = $this->usuarioService->criarConvidado(
                autor: $autor,
                conta: $conta,
                nome: $dados->nome,
                email: $dados->email,
                telefone: $dados->telefone,
                papel: $dados->papel,
            );

            DB::afterCommit(fn () => $this->enviarConvite($conta, $autor, $convidado));

            return $convidado;
        });
    }

    /**
     * @throws OperacaoUsuarioNaoPermitidaException
     */
    public function reenviar(Conta $conta, User $autor, User $convidado): void
    {
        $this->usuarioService->garantirConvitePendente($convidado);
        $this->usuarioService->garantirPodeGerenciar($autor, $convidado->tipo);
        $this->enviarConvite($conta, $autor, $convidado);
    }

    private function enviarConvite(Conta $conta, User $autor, User $convidado): void
    {
        Mail::to($convidado->email)->queue(new ConviteUsuarioMail(
            nomeUsuario: $convidado->name,
            nomeConta: $conta->nome,
            nomeQuemConvidou: $autor->name,
            token: $this->usuarioService->emitirTokenConvite($convidado),
        ));
    }
}
