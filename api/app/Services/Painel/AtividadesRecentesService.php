<?php

declare(strict_types=1);

namespace App\Services\Painel;

use App\Enums\Permissao\PermissoesEnum as P;
use App\Models\Documento;
use App\Models\Guia;
use App\Models\User;
use App\Repositories\Empresa\Contracts\EmpresaRepositoryInterface;
use Illuminate\Support\Collection;

final readonly class AtividadesRecentesService
{
    private const int LIMITE = 5;

    public function __construct(private EmpresaRepositoryInterface $empresas) {}

    public function listar(User $usuario, ?int $empresaId): Collection
    {
        $ids = $this->empresas->idsVisiveis($usuario)
            ->when($empresaId !== null, fn ($consulta) => $consulta->whereKey($empresaId));

        $atividades = collect();
        foreach ([
            'guia' => [Guia::class, P::GUIAS_VER],
            'documento' => [Documento::class, P::DOCUMENTOS_VER],
        ] as $tipo => [$modelo, $permissao]) {
            if (!$usuario->hasPermissionTo($permissao->value)) {
                continue;
            }

            $registros = $modelo::query()
                ->whereIn('empresa_id', clone $ids)
                ->with('empresa:id,razao_social,nome_fantasia')
                ->latest()->orderByDesc('id')
                ->limit(self::LIMITE)
                ->get();

            foreach ($registros as $registro) {
                $atividades->push([
                    'id' => $registro->id,
                    'tipo' => $tipo,
                    'titulo' => $registro instanceof Guia
                        ? $registro->tipo->rotulo().' · '.$registro->competencia->format('m/Y')
                        : $registro->nome,
                    'empresaId' => $registro->empresa_id,
                    'empresaNome' => $registro->empresa->nomeExibicao(),
                    'enviadoEm' => $registro->created_at->toISOString(),
                ]);
            }
        }

        return $atividades->sortByDesc('enviadoEm')->take(self::LIMITE)->values();
    }
}
