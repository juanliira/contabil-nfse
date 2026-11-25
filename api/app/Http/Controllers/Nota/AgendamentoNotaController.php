<?php

declare(strict_types=1);

namespace App\Http\Controllers\Nota;

use App\Data\Nota\EmitirNotaData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Nota\CriarAgendamentoNotaRequest;
use App\Http\Resources\Nota\AgendamentoNotaResource;
use App\Http\Responses\ApiResponseFactory;
use App\Services\Empresa\Contracts\EmpresaServiceInterface;
use App\Services\Nota\AgendamentoNotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AgendamentoNotaController extends Controller
{
    public function __construct(
        private readonly EmpresaServiceInterface $empresas,
        private readonly AgendamentoNotaService $agendamentos,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filtros = $request->validate(['empresaId' => ['sometimes', 'integer', 'min:1'], 'page' => ['sometimes', 'integer', 'min:1']]);
        $agenda = $this->agendamentos->visiveis($request->user())
            ->when(isset($filtros['empresaId']), fn ($q) => $q->where('empresa_id', $filtros['empresaId']))
            ->orderByDesc('id')->paginate(20);

        return ApiResponseFactory::successList(
            itens: AgendamentoNotaResource::collection($agenda->items()),
            mensagem: 'Agendamentos listados.',
            totalItens: $agenda->total(),
            paginaAtual: $agenda->currentPage(),
            itensNaPagina: $agenda->perPage(),
        );
    }

    public function store(CriarAgendamentoNotaRequest $request, string $contaExternalId, int $empresaId): JsonResponse
    {
        $empresa = $this->empresas->buscar($request->user(), $empresaId);
        $agenda = $this->agendamentos->criar(
            $request->user(), $empresa, EmitirNotaData::fromRequest($request),
            (int) $request->validated('diaDoMes'), $request->validated('inicio'), $request->validated('fim'),
        );

        return ApiResponseFactory::success(
            dados: AgendamentoNotaResource::make($agenda),
            mensagem: 'Agendamento salvo.',
            statusCode: $agenda->wasRecentlyCreated ? Response::HTTP_CREATED : Response::HTTP_OK,
        );
    }

    public function alterarPausa(Request $request, string $contaExternalId, int $empresaId, int $agendaId): JsonResponse
    {
        $request->validate(['pausado' => ['required', 'boolean']]);
        $empresa = $this->empresas->buscar($request->user(), $empresaId);
        $agenda = $this->agendamentos->alterarPausa($request->user(), $empresa, $agendaId, $request->boolean('pausado'));

        return ApiResponseFactory::success(dados: AgendamentoNotaResource::make($agenda), mensagem: 'Agendamento atualizado.');
    }
}
