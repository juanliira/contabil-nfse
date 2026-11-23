<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auditoria;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auditoria\ListarAuditoriaRequest;
use App\Http\Responses\ApiResponseFactory;
use App\Services\Auditoria\Contracts\AuditoriaServiceInterface;
use Illuminate\Http\JsonResponse;

class AuditoriaController extends Controller
{
    public function __construct(private readonly AuditoriaServiceInterface $auditoriaService) {}

    public function index(ListarAuditoriaRequest $request): JsonResponse
    {
        $porPagina = (int) $request->input('perPage', 50);
        $resultado = $this->auditoriaService->listar($request->user(), $request->filtros(), (int) $request->input('page', 1), $porPagina);

        return ApiResponseFactory::successList(
            itens: $resultado->items(),
            mensagem: 'Registros de auditoria listados com sucesso.',
            totalItens: $resultado->total(),
            paginaAtual: $resultado->currentPage(),
            itensNaPagina: $porPagina,
        );
    }
}
