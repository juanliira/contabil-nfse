<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\Nota\ConsultarNotaIncertaJob;
use App\Jobs\Nota\EmitirNotaJob;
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

        $this->info("Consultas enfileiradas: {$incertas->count()}. Notas paradas retomadas: {$paradas->count()}.");

        return self::SUCCESS;
    }
}
