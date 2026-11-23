<?php

declare(strict_types=1);

namespace App\Http\Controllers\Empresa;

use App\Data\Empresa\SalvarTextoDescricaoData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Empresa\SalvarTextoDescricaoRequest;
use App\Http\Resources\Empresa\TextoDescricaoResource;
use App\Http\Responses\ApiResponseFactory;
use App\Services\Empresa\Contracts\EmpresaServiceInterface;
use App\Services\Empresa\Contracts\TextoDescricaoServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TextoDescricaoController extends Controller
{
    public function __construct(
        private readonly EmpresaServiceInterface $empresaService,
        private readonly TextoDescricaoServiceInterface $textoService,
    ) {}

    public function index(Request $request, string $contaExternalId, int $empresaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);

        return ApiResponseFactory::success(
            dados: TextoDescricaoResource::collection($this->textoService->listar($empresa)),
            mensagem: 'Textos da empresa.',
            extras: ['variaveis' => TextoDescricaoServiceInterface::VARIAVEIS],
        );
    }

    public function store(SalvarTextoDescricaoRequest $request, string $contaExternalId, int $empresaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        $texto = $this->textoService->criar($empresa, SalvarTextoDescricaoData::fromRequest($request));

        return ApiResponseFactory::success(dados: TextoDescricaoResource::make($texto), mensagem: 'Texto salvo.', statusCode: Response::HTTP_CREATED);
    }

    public function update(SalvarTextoDescricaoRequest $request, string $contaExternalId, int $empresaId, int $textoId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        $texto = $this->textoService->atualizar($empresa, $textoId, SalvarTextoDescricaoData::fromRequest($request));

        return ApiResponseFactory::success(dados: TextoDescricaoResource::make($texto), mensagem: 'Texto atualizado.');
    }

    public function destroy(Request $request, string $contaExternalId, int $empresaId, int $textoId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        $this->textoService->remover($empresa, $textoId);

        return ApiResponseFactory::success(dados: [], mensagem: 'Texto removido.');
    }
}
