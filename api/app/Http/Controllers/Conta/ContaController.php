<?php

declare(strict_types=1);

namespace App\Http\Controllers\Conta;

use App\Data\Conta\AtualizarContaData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Conta\AtualizarContaRequest;
use App\Http\Requests\Conta\EnviarLogoContaRequest;
use App\Http\Resources\ContaResource;
use App\Http\Responses\ApiResponseFactory;
use App\Services\Conta\Contracts\ContaServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContaController extends Controller
{
    public function __construct(
        private readonly ContaServiceInterface $contaService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        return ApiResponseFactory::success(
            dados: ContaResource::make($request->conta()),
            mensagem: 'Conta encontrada.',
        );
    }

    public function update(AtualizarContaRequest $request): JsonResponse
    {
        $conta = $this->contaService->atualizar($request->conta(), AtualizarContaData::fromRequest($request));

        return ApiResponseFactory::success(
            dados: ContaResource::make($conta),
            mensagem: 'Conta atualizada com sucesso.',
        );
    }

    public function enviarLogo(EnviarLogoContaRequest $request): JsonResponse
    {
        $conta = $this->contaService->atualizarLogo($request->conta(), $request->file('logo'));

        return ApiResponseFactory::success(
            dados: ContaResource::make($conta),
            mensagem: 'Logo atualizado com sucesso.',
        );
    }

    public function removerLogo(Request $request): JsonResponse
    {
        $conta = $this->contaService->removerLogo($request->conta());

        return ApiResponseFactory::success(
            dados: ContaResource::make($conta),
            mensagem: 'Logo removido.',
        );
    }
}
