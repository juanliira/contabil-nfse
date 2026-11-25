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
use Illuminate\Support\Facades\Mail;

/**
 * PDF e XML ao tomador e aos e-mails padrão da empresa (M4), uma vez só
 * (`email_enviado_em`). A fila leva só o id; o e-mail é montado aqui.
 */
class EnviarNotaPorEmailJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(public readonly int $notaId) {}

    public function handle(NotaFiscalRepositoryInterface $notas, DocumentosNotaService $documentos): void
    {
        DB::transaction(function () use ($notas, $documentos): void {
            $nota = $notas->travar($this->notaId);
            if ($nota === null || $nota->status !== StatusNotaEnum::AUTORIZADA || $nota->email_enviado_em !== null) {
                return;
            }

            $empresa = Empresa::query()->withoutGlobalScopes()->findOrFail($nota->empresa_id);
            $tomador = $nota->tomador_snapshot['email'] ?? null;
            // Cópia da empresa em cópia oculta: o tomador não vê os e-mails internos do prestador.
            $copias = array_values(array_diff(array_unique((array) $empresa->emails_padrao), [$tomador]));

            if ($tomador === null && $copias === []) {
                return;
            }

            $mensagem = new NotaAutorizadaMail($nota, $empresa->razao_social, pathinfo($documentos->nomeArquivo($nota, 'x'), PATHINFO_FILENAME));
            Mail::to($tomador ?? array_shift($copias))->bcc($copias)->send($mensagem);

            $notas->atualizar($nota, ['email_enviado_em' => now()]);
            $notas->registrarEvento($nota, TipoEventoNotaEnum::EMAIL_ENVIADO, $nota->status, $nota->status, [
                'destinatarios' => ($tomador !== null ? 1 : 0) + count($copias),
            ]);
        });
    }
}
