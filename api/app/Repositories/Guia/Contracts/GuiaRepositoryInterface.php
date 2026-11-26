<?php

declare(strict_types=1);

namespace App\Repositories\Guia\Contracts;

use App\Exceptions\Guia\GuiaNaoEncontradaException;
use App\Models\Empresa;
use App\Models\Guia;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface GuiaRepositoryInterface
{
    /**
     * Guias das empresas dadas, mais novas primeiro. A situação é filtrada pela data (§7.5).
     *
     * @param  array{situacao?: ?string, empresaId?: ?int, ano?: ?int}  $filtros
     * @return Collection<int, Guia>
     */
    public function listar(Builder $idsEmpresas, array $filtros, CarbonImmutable $hoje, int $limite): Collection;

    /**
     * @throws GuiaNaoEncontradaException
     */
    public function buscarDaEmpresa(Empresa $empresa, int $id): Guia;

    /** @param  array<string, mixed>  $dados */
    public function criar(array $dados): Guia;

    /** @param  array<string, mixed>  $dados */
    public function atualizar(Guia $guia, array $dados): Guia;

    public function excluir(Guia $guia): void;
}
