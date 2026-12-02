<?php

declare(strict_types=1);

namespace App\Services\Usuario\Contracts;

use App\Data\Usuario\AtualizarUsuarioData;
use App\Enums\Permissao\PapelEnum;
use App\Enums\Usuario\TipoUsuarioEnum;
use App\Exceptions\Usuario\ConviteInvalidoException;
use App\Exceptions\Usuario\EmailEmUsoException;
use App\Exceptions\Usuario\OperacaoUsuarioNaoPermitidaException;
use App\Models\Conta;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface UsuarioServiceInterface
{
    /**
     * @throws EmailEmUsoException
     */
    public function criarDono(Conta $conta, string $nome, string $email, ?string $telefone, #[\SensitiveParameter] string $senha): User;

    /**
     * Dono de um escritório criado pelo operador (`escritorio:criar`): ativo e com o
     * e-mail dado como verificado, porque o operador responde pelo endereço e o
     * piloto não depende de caixa de entrada. A senha é digitada por quem vai usar.
     *
     * @throws EmailEmUsoException
     */
    public function criarDonoPeloOperador(Conta $conta, string $nome, string $email, ?string $telefone, #[\SensitiveParameter] string $senha): User;

    /**
     * Cria o usuário com status `convidado` e o papel informado. Equipe só o
     * dono convida; cliente, quem tem `clientes.gerenciar`.
     *
     * @throws EmailEmUsoException
     * @throws OperacaoUsuarioNaoPermitidaException
     */
    public function criarConvidado(User $autor, Conta $conta, string $nome, string $email, ?string $telefone, PapelEnum $papel): User;

    /**
     * @throws OperacaoUsuarioNaoPermitidaException
     */
    public function garantirPodeGerenciar(User $autor, TipoUsuarioEnum $tipoDoAlvo): void;

    public function emitirTokenConvite(User $usuario): string;

    /**
     * @throws ConviteInvalidoException
     */
    public function aceitarConvite(int $usuarioId, int $contaId, #[\SensitiveParameter] string $senha, ?string $nome): User;

    /**
     * @param  array{busca?: ?string, status?: ?string, tipo?: ?string}  $filtros
     */
    public function listar(Conta $conta, array $filtros, int $pagina, int $porPagina): LengthAwarePaginator;

    public function buscar(int $usuarioId): User;

    /**
     * @throws OperacaoUsuarioNaoPermitidaException
     */
    public function atualizar(User $autor, User $alvo, AtualizarUsuarioData $dados): User;

    /**
     * @throws OperacaoUsuarioNaoPermitidaException
     */
    public function garantirConvitePendente(User $usuario): void;
}
