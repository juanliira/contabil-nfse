<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\Nota\ConsultarNotaIncertaJob;
use App\Jobs\Nota\EmitirNotaJob;
use App\Jobs\Nota\ReconciliarDocumentosNotaJob;
use App\Models\NotaFiscal;
use App\Repositories\Nota\Contracts\NotaFiscalRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * RN4 e rede de segurança da fila (agendado a cada minuto):
 * - nota incerta com a espera vencida: consulta a Sefin;
 * - nota em processando parada (job perdido ou worker morto): volta para a fila. O job
 *   decide sozinho: sem `enviada_em` envia; com ele, vira incerta e consulta antes.
 */
class ConsultarNotasIncertasCommand extends Command
{
    protected $signature = 'notas:consultar-incertas {--limite=100}';

    protected $description = 'Consulta na Sefin as notas incertas cuja próxima consulta já venceu';

    public function handle(NotaFiscalRepositoryInterface $notas): int
    {
        $agora = CarbonImmutable::now();
        $limite = (int) $this->option('limite');

        $incertas = $notas->incertasParaConsultar($agora, $limite);
        $incertas->each(fn (int $id) => ConsultarNotaIncertaJob::dispatch($id));

        $paradas = $notas->processandoParadas($agora->subMinutes((int) config('nfse.processando_parada_minutos', 5)), $limite);
        $paradas->each(fn (int $id) => EmitirNotaJob::dispatch($id));

        $pendentes = NotaFiscal::query()->withoutGlobalScopes()
            ->where(fn ($q) => $q->where('reconciliar_cancelamento_em', '<=', $agora)
                ->orWhere('recuperar_xml_em', '<=', $agora)
                ->orWhere('recuperar_evento_substituicao_em', '<=', $agora))
            ->orderByRaw('LEAST(reconciliar_cancelamento_em, recuperar_xml_em, recuperar_evento_substituicao_em)')
            ->limit($limite)->pluck('id');
        $pendentes->each(fn (int $id) => ReconciliarDocumentosNotaJob::dispatch($id));

        $this->info("Consultas enfileiradas: {$incertas->count()}. Notas paradas retomadas: {$paradas->count()}. Documentos e eventos pendentes: {$pendentes->count()}.");

        return self::SUCCESS;
    }
}
