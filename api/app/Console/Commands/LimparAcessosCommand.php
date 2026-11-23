<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\RegistroAcesso;
use Illuminate\Console\Command;

class LimparAcessosCommand extends Command
{
    protected $signature = 'acessos:limpar';

    protected $description = 'Apaga registros de acesso mais antigos que o prazo de guarda (config legal.retencao_acessos_dias)';

    public function handle(): int
    {
        $dias = (int) config('legal.retencao_acessos_dias');
        $apagados = RegistroAcesso::query()->where('criado_em', '<', now()->subDays($dias))->delete();

        $this->info("{$apagados} registro(s) de acesso com mais de {$dias} dias apagado(s).");

        return self::SUCCESS;
    }
}
