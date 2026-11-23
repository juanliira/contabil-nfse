<?php

declare(strict_types=1);

namespace App\Repositories\Auditoria;

use App\Models\Auditoria;
use App\Models\User;
use App\Repositories\Auditoria\Contracts\AuditoriaRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditoriaRepository implements AuditoriaRepositoryInterface
{
    public function listar(int $contaId, array $filtros, int $pagina, int $porPagina): LengthAwarePaginator
    {
        return Auditoria::query()
            ->withoutGlobalScopes()
            ->where('conta_id', $contaId)
            ->when($filtros['classe'] ?? null, fn (Builder $q, string $classe) => $q->where('auditable_type', $classe))
            ->when($filtros['acao'] ?? null, fn (Builder $q, string $acao) => $q->where('event', $acao))
            ->when($filtros['usuarioId'] ?? null, fn (Builder $q, int $id) => $q->where('user_type', User::class)->where('user_id', $id))
            ->when($filtros['de'] ?? null, fn (Builder $q, string $de) => $q->where('created_at', '>=', $de.' 00:00:00'))
            ->when($filtros['ate'] ?? null, fn (Builder $q, string $ate) => $q->where('created_at', '<=', $ate.' 23:59:59'))
            ->with([
                'user' => fn (MorphTo $m) => $m->withoutGlobalScopes(),
                // O registro pode ter sido excluído; sem ele, a descrição sai dos valores gravados.
                'auditable' => fn (MorphTo $m) => $m->withoutGlobalScopes(),
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(perPage: $porPagina, page: $pagina);
    }
}
