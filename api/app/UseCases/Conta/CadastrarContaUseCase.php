<?php

declare(strict_types=1);

namespace App\UseCases\Conta;

use App\Data\Conta\CadastrarContaData;
use App\Exceptions\Usuario\EmailEmUsoException;
use App\Models\User;
use App\Services\Auth\Contracts\VerificacaoEmailServiceInterface;
use App\Services\Conta\Contracts\ContaServiceInterface;
use App\Services\Legal\Contracts\AceiteLegalServiceInterface;
use App\Services\Permissao\Contracts\PapelServiceInterface;
use App\Services\Usuario\Contracts\UsuarioServiceInterface;
use Illuminate\Support\Facades\DB;

/**
 * Cadastro público do escritório: cria a conta, os papéis padrão e o usuário Dono
 * numa transação. O e-mail de verificação só sai depois do commit.
 */
readonly class CadastrarContaUseCase
{
    public function __construct(
        private ContaServiceInterface $contaService,
        private PapelServiceInterface $papelService,
        private UsuarioServiceInterface $usuarioService,
        private VerificacaoEmailServiceInterface $verificacaoEmailService,
        private AceiteLegalServiceInterface $aceiteLegalService,
    ) {}

    /**
     * @throws EmailEmUsoException
     */
    public function executar(CadastrarContaData $dados): User
    {
        return DB::transaction(function () use ($dados): User {
            $conta = $this->contaService->criar($dados->nomeConta, $dados->cnpj, $dados->email);
            $this->papelService->criarPapeisPadrao($conta);

            $dono = $this->usuarioService->criarDono(
                conta: $conta,
                nome: $dados->nome,
                email: $dados->email,
                telefone: $dados->telefone,
                senha: $dados->senha,
            );

            // O endpoint só chega aqui com `aceiteTermos` marcado (FormRequest).
            $this->aceiteLegalService->registrar($dono);

            DB::afterCommit(fn () => $this->verificacaoEmailService->enviarToken($dono));

            return $dono;
        });
    }
}
