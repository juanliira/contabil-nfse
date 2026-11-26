<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Repositories\Midia\Contracts\ArquivoAApagarRepositoryInterface;
use App\Services\Midia\ArquivoPrivado;
use Illuminate\Console\Command;

/** Nova tentativa para objetos do bucket que ficaram para apagar (ArquivoPrivado). */
class ApagarArquivosPendentesCommand extends Command
{
    protected $signature = 'arquivos:apagar-pendentes {--listar : Mostra as pendências que já falharam várias vezes}';

    protected $description = 'Apaga do bucket os arquivos de guias e documentos excluídos ou de envios não confirmados';

    public function handle(ArquivoPrivado $arquivos, ArquivoAApagarRepositoryInterface $pendencias): int
    {
        ['apagados' => $apagados, 'falhas' => $falhas] = $arquivos->processarPendentes();
        $this->info("Apagados: {$apagados}. Falhas: {$falhas}.");

        $limite = ArquivoPrivado::TENTATIVAS_ALERTA;
        $repetidas = $pendencias->comFalhasRepetidas($limite);
        if ($repetidas->isNotEmpty()) {
            $this->warn("{$repetidas->count()} pendência(s) com {$limite} ou mais falhas. Confira o armazenamento.");
            if ($this->option('listar')) {
                $this->table(
                    ['id', 'conta', 'caminho', 'motivo', 'tentativas', 'último erro', 'próxima tentativa'],
                    $repetidas->map(fn ($p) => [$p->id, $p->conta_id, $p->caminho, $p->motivo, $p->tentativas, $p->ultimo_erro, $p->proxima_tentativa_em])->all(),
                );
            }
        }

        return self::SUCCESS;
    }
}
