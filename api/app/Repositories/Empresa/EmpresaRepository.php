<?php

declare(strict_types=1);

namespace App\Repositories\Empresa;

use App\Exceptions\Empresa\EmpresaNaoEncontradaException;
use App\Models\Empresa;
use App\Models\User;
use App\Repositories\Empresa\Contracts\EmpresaRepositoryInterface;
use App\Support\Fiscal\Cnpj;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EmpresaRepository implements EmpresaRepositoryInterface
{
    public function listarVisiveis(User $usuario, array $filtros, int $pagina, int $porPagina): LengthAwarePaginator
    {
        $busca = $filtros['busca'] ?? null;
        $documento = Cnpj::limpar($busca) ?? '';

        return $this->visiveis($usuario)
            ->with('certificadoAtivo')
            ->withCount(['atividades', 'usuarios'])
            ->when($busca, fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('razao_social', 'ilike', '%'.addcslashes((string) $busca, '%_\\').'%')
                ->orWhere('nome_fantasia', 'ilike', '%'.addcslashes((string) $busca, '%_\\').'%')
                ->when($documento !== '', fn (Builder $c) => $c->orWhere('cnpj', 'like', "%{$documento}%"))))
            ->when(isset($filtros['ativa']), fn (Builder $q) => $q->where('ativa', $filtros['ativa']))
            ->orderByRaw('coalesce(nome_fantasia, razao_social)')
            ->paginate(perPage: $porPagina, page: $pagina);
    }

    public function buscarVisivel(User $usuario, int $id): Empresa
    {
        $empresa = $this->visiveis($usuario)->find($id);

        if ($empresa === null) {
            throw new EmpresaNaoEncontradaException;
        }

        return $empresa;
    }

    public function idsVisiveis(User $usuario): Builder
    {
        return $this->visiveis($usuario)->select('empresas.id');
    }

    public function cnpjEmUso(int $contaId, string $cnpj, ?int $ignorarId = null): bool
    {
        return Empresa::query()->withoutGlobalScopes()
            ->where('conta_id', $contaId)
            ->where('cnpj', $cnpj)
            ->when($ignorarId, fn (Builder $q) => $q->whereKeyNot($ignorarId))
            ->exists();
    }

    public function criar(array $dados): Empresa
    {
        // refresh(): traz os padrões do banco (regime, numeração da DPS) para o model.
        return Empresa::query()->create($dados)->refresh();
    }

    public function atualizar(Empresa $empresa, array $dados): Empresa
    {
        $empresa->fill($dados)->save();

        return $empresa->refresh();
    }

    public function reservarNumeroDps(Empresa $empresa): array
    {
        $travada = Empresa::query()->withoutGlobalScopes()
            ->where('conta_id', $empresa->conta_id)
            ->whereKey($empresa->id)
            ->lockForUpdate()
            ->firstOrFail(['id', 'serie_dps', 'proximo_numero_dps']);

        // Pela query, sem o model: o contador não é alteração de cadastro e não entra na auditoria.
        Empresa::query()->withoutGlobalScopes()->whereKey($travada->id)->increment('proximo_numero_dps');

        return ['serie' => $travada->serie_dps, 'numero' => $travada->proximo_numero_dps];
    }

    public function sincronizarClientes(Empresa $empresa, array $usuarioIds): void
    {
        $empresa->usuarios()->sync(
            collect($usuarioIds)->mapWithKeys(fn (int $id) => [$id => ['conta_id' => $empresa->conta_id]])->all(),
        );
    }

    /** O recorte do cliente vive aqui, nunca só no front (ESPECIFICACAO §2). */
    private function visiveis(User $usuario): Builder
    {
        return Empresa::query()
            ->where('empresas.conta_id', $usuario->conta_id)
            ->when(!$usuario->ehDoEscritorio(), fn (Builder $q) => $q->whereHas('usuarios', fn (Builder $u) => $u->whereKey($usuario->id)));
    }
}
