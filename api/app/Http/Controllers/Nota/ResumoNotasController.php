<?php

declare(strict_types=1);

namespace App\Http\Controllers\Nota;

use App\Http\Controllers\Controller;
use App\Http\Resources\Nota\AgendamentoNotaResource;
use App\Http\Resources\Nota\EstimativaResource;
use App\Http\Resources\Nota\NotaListaResource;
use App\Http\Resources\Nota\NotaPendenciaResource;
use App\Http\Responses\ApiResponseFactory;
use App\Services\Empresa\Contracts\EmpresaServiceInterface;
use App\Services\Nota\AgendamentoNotaService;
use App\Services\Nota\ResumoNotasService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Números do painel (M8): da empresa (cliente) e da carteira (escritório). */
class ResumoNotasController extends Controller
{
    public function __construct(
        private readonly EmpresaServiceInterface $empresaService,
        private readonly ResumoNotasService $resumo,
        private readonly AgendamentoNotaService $agendamentos,
    ) {}

    public function daEmpresa(Request $request, string $contaExternalId, int $empresaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        $r = $this->resumo->daEmpresa($empresa, $this->mes($request));

        return ApiResponseFactory::success(dados: [
            'competencia' => $r['competencia'],
            'mes' => $r['mes'],
            'mesAnterior' => $r['mesAnterior'],
            'historico' => $r['historico'],
            'das' => $r['das'] !== null ? EstimativaResource::make($r['das']) : null,
            'receita12Meses' => $r['receita12Meses'],
            'limiteSimples' => $r['limiteSimples'],
            'agendamentosComFalha' => AgendamentoNotaResource::collection($this->agendamentos->pendencias($request->user(), $empresa)),
        ], mensagem: 'Resumo da empresa.');
    }

    public function daCarteira(Request $request): JsonResponse
    {
        $r = $this->resumo->daCarteira($request->user(), $this->mes($request));

        return ApiResponseFactory::success(dados: [
            'competencia' => $r['competencia'],
            'mes' => $r['mes'],
            'mesAnterior' => $r['mesAnterior'],
            'historico' => $r['historico'],
            'incertas' => $r['incertas'],
            'agendamentosComFalha' => AgendamentoNotaResource::collection($this->agendamentos->pendencias($request->user())),
            'rejeitadas' => NotaPendenciaResource::collection($r['rejeitadas']),
            'incertasSemResposta' => NotaPendenciaResource::collection($r['incertasSemResposta']),
            'recentes' => NotaListaResource::collection($r['recentes']),
        ], mensagem: 'Resumo da carteira.');
    }

    /** `?mes=AAAA-MM`; sem ele (ou inválido), o mês corrente. */
    private function mes(Request $request): CarbonImmutable
    {
        $mes = (string) $request->query('mes', '');

        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes) === 1
            ? CarbonImmutable::parse("{$mes}-01", (string) config('app.timezone'))
            : CarbonImmutable::now((string) config('app.timezone'));
    }
}
