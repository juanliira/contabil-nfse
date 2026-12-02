<?php

declare(strict_types=1);

namespace App\UseCases\Conta;

use App\Exceptions\Usuario\EmailEmUsoException;
use App\Models\User;
use App\Services\Conta\Contracts\ContaServiceInterface;
use App\Services\Permissao\Contracts\PapelServiceInterface;
use App\Services\Usuario\Contracts\UsuarioServiceInterface;
use Illuminate\Support\Facades\DB;

/**
 * Escritório criado pelo operador, sem o cadastro público e sem e-mail: conta,
 * papéis padrão e o Dono já ativo. Não registra aceite dos termos: isso é do Dono,
 * não de quem roda o comando. As duas etapas continuam obrigatórias no primeiro acesso.
 */
readonly class CriarEscritorioUseCase
{
    public function __construct(
        private ContaServiceInterface $contaService,
        private PapelServiceInterface $papelService,
        private UsuarioServiceInterface $usuarioService,
    ) {}

    /**
     * @throws EmailEmUsoException
     */
    public function executar(string $nomeConta, ?string $cnpj, string $nome, string $email, ?string $telefone, #[\SensitiveParameter] string $senha): User
    {
        return DB::transaction(function () use ($nomeConta, $cnpj, $nome, $email, $telefone, $senha): User {
            $conta = $this->contaService->criar($nomeConta, $cnpj, $email);
            $this->papelService->criarPapeisPadrao($conta);

            return $this->usuarioService->criarDonoPeloOperador($conta, $nome, $email, $telefone, $senha);
        });
    }
}
