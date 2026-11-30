<?php

declare(strict_types=1);

namespace App\Jobs\Nota;

use App\Enums\Nota\StatusNotaEnum;
use App\Enums\Nota\TipoEventoNotaEnum;
use App\Mail\NotaAutorizadaMail;
use App\Models\Empresa;
use App\Repositories\Nota\Contracts\NotaFiscalRepositoryInterface;
use App\Services\Nota\DocumentosNotaService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** PDF e XML aos destinatários fixados na emissão. A fila leva só o ID. */
class EnviarNotaPorEmailJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $notaId) {}

    public function handle(NotaFiscalRepositoryInterface $notas, DocumentosNotaService $documentos): void
    {
        $envio = DB::transaction(function () use ($notas) {
            $nota = $notas->travar($this->notaId);
            if ($nota === null || $nota->status !== StatusNotaEnum::AUTORIZADA
                || $nota->email_enviado_em !== null || $nota->email_envio_iniciado_em !== null) {
                return null;
            }

            $tomador = $nota->tomador_snapshot['email'] ?? null;
            // Notas antigas só têm o tomador no snapshot. O cadastro atual não recupera as cópias históricas.
            $copias = array_values(array_diff(array_unique($nota->dados_fiscais['emails_copia'] ?? []), [$tomador]));
            $destinatario = $tomador ?? array_shift($copias);
            if ($destinatario === null) {
                return null;
            }

            $prestador = $nota->dados_fiscais['nome_prestador']
                ?? Empresa::query()->withoutGlobalScopes()->findOrFail($nota->empresa_id)->razao_social;

            // Se o processo cair depois deste commit, a entrega fica incerta e o job não repete o e-mail.
            $notas->atualizar($nota, ['email_envio_iniciado_em' => now()]);

            return [$nota, $destinatario, $copias, $prestador];
        });
        if ($envio === null) {
            return;
        }

        [$nota, $destinatario, $copias, $prestador] = $envio;
        try {
            $mensagem = new NotaAutorizadaMail($nota, $prestador, pathinfo($documentos->nomeArquivo($nota, 'x'), PATHINFO_FILENAME));
            Mail::to($destinatario)->bcc($copias)->send($mensagem);
        } catch (Throwable) {
            Log::warning('Entrega do e-mail fiscal incerta.', ['nota_id' => $nota->id]);

            return;
        }

        DB::transaction(function () use ($notas, $copias): void {
            $nota = $notas->travar($this->notaId);
            if ($nota === null) {
                return;
            }
            $notas->atualizar($nota, ['email_enviado_em' => now()]);
            $notas->registrarEvento($nota, TipoEventoNotaEnum::EMAIL_ENVIADO, $nota->status, $nota->status, [
                'destinatarios' => 1 + count($copias),
            ]);
        });
    }
}
