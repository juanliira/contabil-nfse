<?php

declare(strict_types=1);

namespace App\Repositories\Nota\Contracts;

use App\Enums\Nota\StatusNotaEnum;
use App\Enums\Nota\TipoEventoNotaEnum;
use App\Exceptions\Nota\NotaNaoEncontradaException;
use App\Models\Empresa;
use App\Models\NotaFiscal;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface NotaFiscalRepositoryInterface
{
    public function porReferencia(Empresa $empresa, string $referencia): ?NotaFiscal;

    /** @param  array<string, mixed>  $dados */
    public function criar(array $dados): NotaFiscal;

    /**
     * @throws NotaNaoEncontradaException
     */
    public function buscarDaEmpresa(Empresa $empresa, int $id): NotaFiscal;

    /**
     * @param  array{status?: ?string, de?: ?string, ate?: ?string, busca?: ?string}  $filtros
     */
    public function listar(Empresa $empresa, array $filtros, int $pagina, int $porPagina): LengthAwarePaginator;

    /**
     * Notas de várias empresas (T4 do escritório; o cliente, só as dele).
     *
     * @param  array{status?: ?string, de?: ?string, ate?: ?string, busca?: ?string, empresaId?: ?int}  $filtros
     */
    public function listarDasEmpresas(Builder $idsEmpresas, array $filtros, int $pagina, int $porPagina): LengthAwarePaginator;

    /**
     * Notas com XML no período (ZIP por período).
     *
     * @return Collection<int, NotaFiscal>
     */
    public function comDocumentosNoPeriodo(Empresa $empresa, CarbonImmutable $de, CarbonImmutable $ate, int $limite): Collection;

    /** Trava a linha (FOR UPDATE) fora do recorte da conta: uso de job. Chamar em transação. */
    public function travar(int $id): ?NotaFiscal;

    /** @param  array<string, mixed>  $campos */
    public function atualizar(NotaFiscal $nota, array $campos): NotaFiscal;

    /** @param  array<string, mixed>  $detalhe */
    public function registrarEvento(NotaFiscal $nota, TipoEventoNotaEnum $tipo, ?StatusNotaEnum $anterior, ?StatusNotaEnum $novo, array $detalhe = [], ?int $userId = null): void;

    /** @return Collection<int, int> ids das notas incertas com consulta vencida */
    public function incertasParaConsultar(CarbonImmutable $agora, int $limite): Collection;

    /** RN7: há nota nova substituindo esta ainda sem resposta (processando ou incerta)? */
    public function temSubstitutaEmAndamento(NotaFiscal $original): bool;

    /** @return Collection<int, int> ids das notas em `processando` sem mudança desde `$antes` (job perdido) */
    public function processandoParadas(CarbonImmutable $antes, int $limite): Collection;

    /** Soma das notas autorizadas da empresa com competência no intervalo [de, ate]. */
    public function receitaAutorizada(Empresa $empresa, CarbonImmutable $de, CarbonImmutable $ate): string;

    /**
     * Última nota de cada tomador (sugestão de valor e descrição na tela de emissão).
     *
     * @param  list<int>  $tomadorIds
     * @return Collection<int, NotaFiscal> por tomador_id
     */
    public function ultimaPorTomador(Empresa $empresa, array $tomadorIds): Collection;

    /** Primeira competência com nota autorizada, para a proporção da receita inicial (RN8). */
    public function primeiraCompetenciaAutorizada(Empresa $empresa): ?CarbonImmutable;
}
