<?php

declare(strict_types=1);

namespace App\Repositories\User\Contracts;

use App\Exceptions\Usuario\UsuarioNaoEncontradoException;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface UserRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $dados
     */
    public function criar(array $dados): User;

    /**
     * Busca dentro do escopo da conta atual (se houver contexto).
     *
     * @throws UsuarioNaoEncontradoException
     */
    public function buscarPorId(int $id): User;

    /**
     * Busca global por e-mail (login, redefinição de senha, verificação).
     */
    public function buscarPorEmail(string $email): ?User;

    /**
     * Busca global por id, ignorando o escopo de conta (tokens transacionais).
     *
     * @throws UsuarioNaoEncontradoException
     */
    public function buscarPorIdGlobal(int $id): User;

    /** Usuário com a linha travada (`FOR UPDATE`); chamar dentro de transação. */
    public function travarParaAtualizar(int $id): ?User;

    public function emailEmUso(string $email): bool;

    /**
     * @param  array{busca?: ?string, status?: ?string, tipo?: ?string}  $filtros
     */
    public function listarDaConta(int $contaId, array $filtros, int $pagina, int $porPagina): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $dados
     */
    public function atualizar(User $usuario, array $dados): User;

    public function atualizarSenha(User $usuario, #[\SensitiveParameter] string $novaSenha): void;

    /** Derruba as sessões abertas (cookie) do usuário. */
    public function encerrarSessoes(User $usuario): void;

    public function confirmarVerificacaoEmail(User $usuario): void;
}
