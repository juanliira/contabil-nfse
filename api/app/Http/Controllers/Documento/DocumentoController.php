<?php

declare(strict_types=1);

namespace App\Http\Controllers\Documento;

use App\Enums\Guia\CategoriaDocumentoEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Documento\SalvarDocumentoRequest;
use App\Http\Resources\Documento\DocumentoResource;
use App\Http\Responses\ApiResponseFactory;
use App\Services\Documento\DocumentoService;
use App\Services\Empresa\Contracts\EmpresaServiceInterface;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/** Documentos e pró-labore (M7). A empresa passa sempre pelo recorte do usuário. */
class DocumentoController extends Controller
{
    public function __construct(
        private readonly EmpresaServiceInterface $empresaService,
        private readonly DocumentoService $documentoService,
    ) {}

    public function index(Request $request, string $contaExternalId, int $empresaId): JsonResponse
    {
        $filtros = $request->validate([
            'categoria' => ['nullable', Rule::in(CategoriaDocumentoEnum::valores())],
            'ano' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);

        return ApiResponseFactory::success(dados: DocumentoResource::collection($this->documentoService->listar($empresa, $filtros)), mensagem: 'Documentos.');
    }

    public function store(SalvarDocumentoRequest $request, string $contaExternalId, int $empresaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        $competencia = $request->validated('competencia');
        $documento = $this->documentoService->criar(
            $request->user(), $empresa,
            CategoriaDocumentoEnum::from((string) $request->validated('categoria')),
            trim((string) $request->validated('nome')),
            $competencia ? CarbonImmutable::parse("{$competencia}-01") : null,
            $request->file('arquivo'),
        );

        return ApiResponseFactory::success(dados: DocumentoResource::make($documento), mensagem: 'Documento enviado.', statusCode: Response::HTTP_CREATED);
    }

    public function destroy(Request $request, string $contaExternalId, int $empresaId, int $documentoId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        $this->documentoService->excluir($empresa, $documentoId);

        return ApiResponseFactory::success(dados: [], mensagem: 'Documento excluído.');
    }

    public function arquivo(Request $request, string $contaExternalId, int $empresaId, int $documentoId): Response
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        ['conteudo' => $conteudo, 'nomeArquivo' => $nome, 'tipo' => $tipo] = $this->documentoService->arquivo($empresa, $documentoId);

        return response($conteudo, Response::HTTP_OK, [
            'Content-Type' => $tipo,
            // Download, nunca aberto no navegador do portal (parecer de segurança). O nome não leva dado pessoal.
            'Content-Disposition' => 'attachment; filename="'.$nome.'"',
            'Cache-Control' => 'no-store',
            // Imagem enviada por terceiro nunca roda como página.
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
