<?php

declare(strict_types=1);

namespace App\Http\Controllers\Guia;

use App\Data\Guia\SalvarGuiaData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Guia\ListarGuiasRequest;
use App\Http\Requests\Guia\MarcarGuiaPagaRequest;
use App\Http\Requests\Guia\SalvarGuiaRequest;
use App\Http\Resources\Guia\GuiaResource;
use App\Http\Responses\ApiResponseFactory;
use App\Services\Empresa\Contracts\EmpresaServiceInterface;
use App\Services\Guia\GuiaService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Guias de imposto (M6). A empresa passa sempre pelo recorte do usuário. */
class GuiaController extends Controller
{
    public function __construct(
        private readonly EmpresaServiceInterface $empresaService,
        private readonly GuiaService $guiaService,
    ) {}

    /** Guias de todas as empresas visíveis (T14; `empresaId` filtra uma). */
    public function index(ListarGuiasRequest $request): JsonResponse
    {
        $filtros = [...$request->only(['situacao']), 'empresaId' => $request->integer('empresaId') ?: null, 'ano' => $request->integer('ano') ?: null];

        return ApiResponseFactory::success(dados: GuiaResource::collection($this->guiaService->listarVisiveis($request->user(), $filtros)), mensagem: 'Guias.');
    }

    public function store(SalvarGuiaRequest $request, string $contaExternalId, int $empresaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        $guia = $this->guiaService->criar($request->user(), $empresa, SalvarGuiaData::fromRequest($request), $request->file('arquivo'));

        return ApiResponseFactory::success(dados: GuiaResource::make($guia->load('empresa')), mensagem: 'Guia enviada.', statusCode: Response::HTTP_CREATED);
    }

    public function marcarPaga(MarcarGuiaPagaRequest $request, string $contaExternalId, int $empresaId, int $guiaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        $pagaEm = $request->validated('pagaEm');
        $guia = $this->guiaService->marcarPaga($request->user(), $empresa, $guiaId, $pagaEm ? CarbonImmutable::parse($pagaEm) : null);

        return ApiResponseFactory::success(dados: GuiaResource::make($guia->load(['empresa', 'pagador'])), mensagem: 'Guia marcada como paga.');
    }

    public function desfazerPagamento(Request $request, string $contaExternalId, int $empresaId, int $guiaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);

        return ApiResponseFactory::success(dados: GuiaResource::make($this->guiaService->desfazerPagamento($empresa, $guiaId)->load('empresa')), mensagem: 'Pagamento desfeito.');
    }

    public function destroy(Request $request, string $contaExternalId, int $empresaId, int $guiaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        $this->guiaService->excluir($empresa, $guiaId);

        return ApiResponseFactory::success(dados: [], mensagem: 'Guia excluída.');
    }

    public function arquivo(Request $request, string $contaExternalId, int $empresaId, int $guiaId): Response
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        ['conteudo' => $conteudo, 'nomeArquivo' => $nome] = $this->guiaService->arquivo($empresa, $guiaId);

        return response($conteudo, Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            // Download, nunca aberto no navegador do portal (parecer de segurança). O nome não leva dado pessoal.
            'Content-Disposition' => 'attachment; filename="'.$nome.'"',
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
