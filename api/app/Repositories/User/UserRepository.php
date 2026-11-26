<?php

declare(strict_types=1);

namespace App\Repositories\User;

use App\Exceptions\Usuario\UsuarioNaoEncontradoException;
use App\Models\User;
use App\Repositories\User\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class UserRepository implements UserRepositoryInterface
{
    public function criar(array $dados): User
    {
        return User::query()->create($dados);
    }

    public function buscarPorId(int $id): User
    {
        return User::query()->find($id) ?? throw new UsuarioNaoEncontradoException;
    }

    public function buscarPorEmail(string $email): ?User
    {
        return User::query()
            ->withoutGlobalScope('conta')
            ->where('email', mb_strtolower(trim($email)))
            ->first();
    }

    public function buscarPorIdGlobal(int $id): User
    {
        return User::query()->withoutGlobalScope('conta')->find($id)
            ?? throw new UsuarioNaoEncontradoException;
    }

    /** Trava a linha até o fim da transação: quem chega depois espera e vê o estado novo. */
    public function travarParaAtualizar(int $id): ?User
    {
        return User::query()->withoutGlobalScope('conta')->lockForUpdate()->find($id);
    }

    public function emailEmUso(string $email): bool
    {
        return User::query()
            ->withoutGlobalScope('conta')
            ->withTrashed()
            ->where('email', mb_strtolower(trim($email)))
            ->exists();
    }

    public function listarDaConta(int $contaId, array $filtros, int $pagina, int $porPagina): LengthAwarePaginator
    {
        $busca = $filtros['busca'] ?? null;
        $status = $filtros['status'] ?? null;
        $tipo = $filtros['tipo'] ?? null;

        return User::query()
            ->where('conta_id', $contaId)
            ->with('roles')
            ->when($busca, fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'ilike', '%'.addcslashes($busca, '%_\\').'%')
                ->orWhere('email', 'ilike', '%'.addcslashes($busca, '%_\\').'%')))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($tipo, fn ($q) => $q->where('tipo', $tipo))
            ->orderBy('name')
            ->paginate(perPage: $porPagina, page: $pagina);
    }

    public function atualizar(User $usuario, array $dados): User
    {
        $usuario->fill($dados)->save();

        return $usuario->refresh();
    }

    public function atualizarSenha(User $usuario, #[\SensitiveParameter] string $novaSenha): void
    {
        $usuario->forceFill(['password' => $novaSenha])->save();
        // Versão monotônica: invalida no banco todo link de redefinição emitido antes desta troca.
        User::query()->withoutGlobalScope('conta')->whereKey($usuario->id)->increment('versao_senha');
        $usuario->refresh();
    }

    public function encerrarSessoes(User $usuario): void
    {
        DB::table('sessions')->where('user_id', $usuario->id)->delete();
    }

    public function confirmarVerificacaoEmail(User $usuario): void
    {
        if ($usuario->email_verified_at === null) {
            $usuario->forceFill(['email_verified_at' => now()])->save();
        }
    }
}
