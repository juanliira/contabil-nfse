<?php

declare(strict_types=1);

namespace App\Http\Controllers\Empresa;

use App\Data\Empresa\SalvarAtividadeData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Empresa\SalvarAtividadeRequest;
use App\Http\Resources\Empresa\AtividadeResource;
use App\Http\Responses\ApiResponseFactory;
use App\Services\Empresa\Contracts\AtividadeServiceInterface;
use App\Services\Empresa\Contracts\EmpresaServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AtividadeController extends Controller
{
    public function __construct(
        private readonly EmpresaServiceInterface $empresaService,
        private readonly AtividadeServiceInterface $atividadeService,
    ) {}

    public function index(Request $request, string $contaExternalId, int $empresaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);

        return ApiResponseFactory::success(
            dados: AtividadeResource::collection($this->atividadeService->listar($empresa)),
            mensagem: 'Atividades da empresa.',
        );
    }

    public function store(SalvarAtividadeRequest $request, string $contaExternalId, int $empresaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        $atividade = $this->atividadeService->criar($empresa, SalvarAtividadeData::fromRequest($request));

        return ApiResponseFactory::success(dados: AtividadeResource::make($atividade), mensagem: 'Atividade cadastrada.', statusCode: Response::HTTP_CREATED);
    }

    public function update(SalvarAtividadeRequest $request, string $contaExternalId, int $empresaId, int $atividadeId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        $atividade = $this->atividadeService->atualizar($empresa, $atividadeId, SalvarAtividadeData::fromRequest($request));

        return ApiResponseFactory::success(dados: AtividadeResource::make($atividade), mensagem: 'Atividade atualizada.');
    }

    public function destroy(Request $request, string $contaExternalId, int $empresaId, int $atividadeId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        $this->atividadeService->remover($empresa, $atividadeId);

        return ApiResponseFactory::success(dados: [], mensagem: 'Atividade removida.');
    }

    public function padrao(Request $request, string $contaExternalId, int $empresaId, int $atividadeId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        $atividade = $this->atividadeService->tornarPadrao($empresa, $atividadeId);

        return ApiResponseFactory::success(dados: AtividadeResource::make($atividade), mensagem: 'Atividade padrão definida.');
    }
}
