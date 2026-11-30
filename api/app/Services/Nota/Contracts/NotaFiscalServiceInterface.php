<?php

declare(strict_types=1);

namespace App\Services\Nota\Contracts;

use App\Data\Nota\EmitirNotaData;
use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Exceptions\Nota\DadosNotaInvalidosException;
use App\Exceptions\Nota\DanfseIndisponivelException;
use App\Exceptions\Nota\EmpresaNaoPodeEmitirException;
use App\Exceptions\Nota\NotaNaoEncontradaException;
use App\Models\Empresa;
use App\Models\NotaFiscal;
use App\Models\Tomador;
use App\Models\User;
use App\Services\Fiscal\EstimativaImposto;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/** Notas fiscais do lado do pedido (ESPECIFICACAO M4, §7). O envio é do EnvioNotaService. */
interface NotaFiscalServiceInterface
{
    /**
     * Cria a nota em `processando` e põe na fila. A mesma referência devolve a nota já criada (RN3).
     *
     * @return array{nota: NotaFiscal, criada: bool}
     *
     * @throws EmpresaNaoPodeEmitirException
     * @throws DadosNotaInvalidosException
     */
    public function emitir(User $autor, Empresa $empresa, EmitirNotaData $dados): array;

    /**
     * RN7: nova nota que substitui uma autorizada. A anterior só vira `substituida`
     * quando a nova for autorizada; recusada a nova, nada muda na anterior.
     *
     * @return array{nota: NotaFiscal, criada: bool}
     *
     * @throws NotaNaoEncontradaException
     * @throws EmpresaNaoPodeEmitirException
     * @throws DadosNotaInvalidosException
     */
    public function substituir(User $autor, Empresa $empresa, int $notaId, EmitirNotaData $dados, string $codigoMotivo, string $motivo): array;

    /** @param  array{status?: ?string, de?: ?string, ate?: ?string, busca?: ?string}  $filtros */
    public function listar(Empresa $empresa, array $filtros, int $pagina, int $porPagina): LengthAwarePaginator;

    /**
     * Notas de todas as empresas que a pessoa vê (T4; o cliente, só as dele).
     *
     * @param  array{status?: ?string, de?: ?string, ate?: ?string, busca?: ?string, empresaId?: ?int}  $filtros
     */
    public function listarVisiveis(User $usuario, array $filtros, int $pagina, int $porPagina): LengthAwarePaginator;

    /** @return array{itens: Collection<int, NotaFiscal>, proximo: ?int} */
    public function prepararZip(Empresa $empresa, AmbienteEmissaoEnum $ambiente, CarbonImmutable $de, CarbonImmutable $ate, int $apos): array;

    /**
     * ZIP com XML e PDF das notas do período, escrito direto em `$saida` (sem arquivo temporário).
     *
     * @param  Collection<int, NotaFiscal>  $notas
     * @param  resource  $saida
     */
    public function escreverZip(Collection $notas, ?int $proximo, $saida): void;

    /**
     * @throws NotaNaoEncontradaException
     */
    public function buscar(Empresa $empresa, int $id): NotaFiscal;

    /**
     * XML da NFS-e autorizada, para download autenticado (sem link que circule).
     *
     * @return array{conteudo: string, nomeArquivo: string}
     *
     * @throws NotaNaoEncontradaException
     */
    public function xml(Empresa $empresa, int $id): array;

    /**
     * PDF (DANFSe) da nota autorizada, cancelada ou substituída.
     *
     * @return array{conteudo: string, nomeArquivo: string}
     *
     * @throws NotaNaoEncontradaException
     * @throws DanfseIndisponivelException
     */
    public function pdf(Empresa $empresa, int $id): array;

    /** RN8 para a tela de emissão, enquanto o valor é digitado. */
    public function estimar(Empresa $empresa, string $valor, ?CarbonImmutable $competencia): EstimativaImposto;

    /** @return Collection<int, Tomador> */
    public function tomadoresRecentes(Empresa $empresa, ?string $busca): Collection;
}
