<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\AgendamentoNota;
use App\Services\Nota\AgendamentoNotaService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class EmitirNotasAgendadasCommand extends Command
{
    protected $signature = 'notas:emitir-agendadas';

    protected $description = 'Cria os pedidos de emissão mensal com data programada até hoje';

    public function handle(AgendamentoNotaService $agendamentos): int
    {
        $hoje = CarbonImmutable::today(config('app.timezone'));
        $status = self::SUCCESS;
        foreach (AgendamentoNota::query()->whereNull('pausado_em')
            ->where('proxima_emissao', '<=', $hoje->toDateString())->lazyById(100, 'id') as $agenda) {
            try {
                $agendamentos->executar($agenda->id, $hoje);
            } catch (Throwable $e) {
                Log::error('[AgendamentoNota] Falha ao processar agendamento', ['agendamento_id' => $agenda->id, 'tipo' => $e::class]);
                AgendamentoNota::query()->whereKey($agenda->id)->whereNull('pausado_em')
                    ->where('proxima_emissao', '<=', $hoje->toDateString())
                    ->update(['falha' => 'Não foi possível iniciar a emissão. O agendador tentará novamente.']);
                $status = self::FAILURE;
            }
        }

        return $status;
    }
}
