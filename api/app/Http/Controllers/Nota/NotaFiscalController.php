<?php

declare(strict_types=1);

namespace App\Http\Controllers\Nota;

use App\Data\Nota\EmitirNotaData;
use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Nota\BaixarZipNotasRequest;
use App\Http\Requests\Nota\CancelarNotaRequest;
use App\Http\Requests\Nota\EmitirNotaRequest;
use App\Http\Requests\Nota\EstimarNotaRequest;
use App\Http\Requests\Nota\ListarNotasRequest;
use App\Http\Requests\Nota\SubstituirNotaRequest;
use App\Http\Resources\Nota\EstimativaResource;
use App\Http\Resources\Nota\NotaFiscalResource;
use App\Http\Resources\Nota\NotaListaResource;
use App\Http\Resources\Nota\TomadorResource;
use App\Http\Responses\ApiResponseFactory;
use App\Services\Empresa\Contracts\EmpresaServiceInterface;
use App\Services\Nota\CancelamentoNotaService;
use App\Services\Nota\Contracts\NotaFiscalServiceInterface;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Notas de uma empresa (ESPECIFICACAO M4). A empresa passa sempre pelo recorte do usuário. */
class NotaFiscalController extends Controller
{
    public function __construct(
        private readonly EmpresaServiceInterface $empresaService,
        private readonly NotaFiscalServiceInterface $notaService,
        private readonly CancelamentoNotaService $cancelamento,
    ) {}

    public function index(ListarNotasRequest $request, string $contaExternalId, int $empresaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        $porPagina = (int) $request->input('perPage', 20);
        $resultado = $this->notaService->listar($empresa, $request->only(['status', 'de', 'ate', 'busca']), (int) $request->input('page', 1), $porPagina);

        return ApiResponseFactory::successList(
            itens: NotaListaResource::collection($resultado->items()),
            mensagem: 'Notas listadas.',
            totalItens: $resultado->total(),
            paginaAtual: $resultado->currentPage(),
            itensNaPagina: $porPagina,
        );
    }

    /** T4: notas de todas as empresas visíveis (o cliente, só as dele). */
    public function indexConta(ListarNotasRequest $request): JsonResponse
    {
        $porPagina = (int) $request->input('perPage', 20);
        $filtros = [...$request->only(['status', 'de', 'ate', 'busca']), 'empresaId' => $request->integer('empresaId') ?: null];
        $resultado = $this->notaService->listarVisiveis($request->user(), $filtros, (int) $request->input('page', 1), $porPagina);

        return ApiResponseFactory::successList(
            itens: NotaListaResource::collection($resultado->items()),
            mensagem: 'Notas listadas.',
            totalItens: $resultado->total(),
            paginaAtual: $resultado->currentPage(),
            itensNaPagina: $porPagina,
        );
    }

    public function zip(BaixarZipNotasRequest $request, string $contaExternalId, int $empresaId): StreamedResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        $de = CarbonImmutable::parse((string) $request->validated('de'));
        $ate = CarbonImmutable::parse((string) $request->validated('ate'));
        $ambiente = $request->enum('ambiente', AmbienteEmissaoEnum::class) ?? $empresa->ambiente_emissao;
        $apos = $request->integer('apos');
        ['itens' => $notas, 'proximo' => $proximo] = $this->notaService->prepararZip($empresa, $ambiente, $de, $ate, $apos);
        $nome = "notas-{$empresa->cnpj}-{$ambiente->value}-{$de->format('Ymd')}-{$ate->format('Ymd')}-{$apos}.zip";
        $cabecalhos = ['Content-Type' => 'application/zip', 'Cache-Control' => 'no-store'];
        if ($proximo !== null) {
            $cabecalhos['X-Proximo-Cursor'] = (string) $proximo;
        }

        return response()->streamDownload(function () use ($notas, $proximo): void {
            $saida = fopen('php://output', 'wb');
            try {
                $this->notaService->escreverZip($notas, $proximo, $saida);
            } finally {
                fclose($saida);
            }
        }, $nome, $cabecalhos);
    }

    public function store(EmitirNotaRequest $request, string $contaExternalId, int $empresaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        ['nota' => $nota, 'criada' => $criada] = $this->notaService->emitir($request->user(), $empresa, EmitirNotaData::fromRequest($request));

        return ApiResponseFactory::success(
            dados: NotaFiscalResource::make($nota),
            mensagem: $criada ? 'Nota enviada para emissão.' : 'Este pedido já foi recebido: a nota é a mesma.',
            statusCode: $criada ? Response::HTTP_CREATED : Response::HTTP_OK,
        );
    }

    public function cancelar(CancelarNotaRequest $request, string $contaExternalId, int $empresaId, int $notaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        $nota = $this->cancelamento->cancelar($request->user(), $empresa, $notaId, (string) $request->validated('codigoMotivo'), trim((string) $request->validated('motivo')));

        return ApiResponseFactory::success(dados: NotaFiscalResource::make($nota), mensagem: 'Nota cancelada na Sefin.');
    }

    public function substituir(SubstituirNotaRequest $request, string $contaExternalId, int $empresaId, int $notaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        ['nota' => $nota, 'criada' => $criada] = $this->notaService->substituir(
            $request->user(), $empresa, $notaId, EmitirNotaData::fromRequest($request),
            (string) $request->validated('codigoMotivo'), trim((string) $request->validated('motivo')),
        );

        return ApiResponseFactory::success(
            dados: NotaFiscalResource::make($nota),
            mensagem: $criada ? 'Nota substituta enviada para emissão.' : 'Este pedido já foi recebido: a nota é a mesma.',
            statusCode: $criada ? Response::HTTP_CREATED : Response::HTTP_OK,
        );
    }

    public function show(Request $request, string $contaExternalId, int $empresaId, int $notaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);

        return ApiResponseFactory::success(dados: NotaFiscalResource::make($this->notaService->buscar($empresa, $notaId)), mensagem: 'Nota.');
    }

    public function xml(Request $request, string $contaExternalId, int $empresaId, int $notaId): Response
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        ['conteudo' => $conteudo, 'nomeArquivo' => $nome] = $this->notaService->xml($empresa, $notaId);

        return response($conteudo, Response::HTTP_OK, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$nome.'"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function pdf(Request $request, string $contaExternalId, int $empresaId, int $notaId): Response
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        ['conteudo' => $conteudo, 'nomeArquivo' => $nome] = $this->notaService->pdf($empresa, $notaId);

        return response($conteudo, Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$nome.'"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function estimativa(EstimarNotaRequest $request, string $contaExternalId, int $empresaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        $competencia = $request->validated('competencia');
        $estimativa = $this->notaService->estimar($empresa, (string) $request->validated('valor'), $competencia ? CarbonImmutable::parse($competencia) : null);

        return ApiResponseFactory::success(dados: EstimativaResource::make($estimativa), mensagem: 'Imposto estimado.');
    }

    public function consultarCnpjTomador(Request $request, string $contaExternalId, int $empresaId, string $cnpj): JsonResponse
    {
        $this->empresaService->buscar($request->user(), $empresaId);
        $dados = $this->empresaService->consultarCnpj(strtoupper($cnpj));

        if ($dados === null || trim($dados->razaoSocial) === '') {
            return ApiResponseFactory::notFound('Razão social não encontrada.', 'CNPJ_NAO_ENCONTRADO');
        }

        return ApiResponseFactory::success(dados: ['razaoSocial' => $dados->razaoSocial], mensagem: 'Razão social do tomador.');
    }

    public function tomadores(Request $request, string $contaExternalId, int $empresaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        $busca = $request->string('busca')->limit(100, '')->toString();

        return ApiResponseFactory::success(
            dados: TomadorResource::collection($this->notaService->tomadoresRecentes($empresa, $busca !== '' ? $busca : null)),
            mensagem: 'Tomadores recentes.',
        );
    }
}
