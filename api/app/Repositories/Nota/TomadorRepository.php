<?php

declare(strict_types=1);

namespace App\Repositories\Nota;

use App\Models\Empresa;
use App\Models\Tomador;
use App\Repositories\Nota\Contracts\TomadorRepositoryInterface;
use Illuminate\Support\Collection;

class TomadorRepository implements TomadorRepositoryInterface
{
    public function salvarUso(Empresa $empresa, array $dados): Tomador
    {
        return Tomador::query()->withoutGlobalScopes()->updateOrCreate(
            ['empresa_id' => $empresa->id, 'documento' => $dados['documento']],
            [...$dados, 'conta_id' => $empresa->conta_id, 'ultimo_uso_em' => now()],
        );
    }

    public function recentes(Empresa $empresa, ?string $busca, int $limite): Collection
    {
        $busca = trim((string) $busca);
        $digitos = preg_replace('/\D/', '', $busca);

        return Tomador::query()
            ->where('empresa_id', $empresa->id)
            ->when($busca !== '', function ($q) use ($busca, $digitos) {
                $q->where(fn ($q) => $q->where('nome', 'ILIKE', '%'.$busca.'%')
                    ->when($digitos !== '', fn ($q) => $q->orWhere('documento', 'LIKE', $digitos.'%')));
            })
            ->orderByDesc('ultimo_uso_em')
            ->limit($limite)
            ->get();
    }
}
