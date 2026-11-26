<?php

declare(strict_types=1);

namespace App\Http\Controllers\Painel;

use App\Http\Responses\ApiResponseFactory;
use App\Services\Painel\AtividadesRecentesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final readonly class AtividadesRecentesController
{
    public function __invoke(Request $request, AtividadesRecentesService $atividades): JsonResponse
    {
        $filtros = $request->validate(['empresaId' => ['sometimes', 'integer', 'min:1']]);
        $empresaId = isset($filtros['empresaId']) ? (int) $filtros['empresaId'] : null;

        return ApiResponseFactory::success(
            dados: $atividades->listar($request->user(), $empresaId),
            mensagem: 'Atividades recentes.',
        );
    }
}
