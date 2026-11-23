<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Deixa a conta de demonstração no estado que a suíte e2e espera, antes e
 * depois de rodar. Só em ambiente local e só em contas `demo`:
 * - apaga usuários convidados pela suíte (e-mail `@e2e.invalid`);
 * - `dono@demo.local` fica com duas etapas ativas e a chave fixa abaixo
 *   (a mesma de `web/e2e/helpers.ts`), para a suíte gerar o código;
 * - `equipe@demo.local` fica sem duas etapas, para a suíte ativar pela tela.
 */
class PrepararE2eCommand extends Command
{
    /** Chave pública de propósito: vale só para a conta demo local. */
    public const string SEGREDO_TOTP_DEMO = 'KRSXG5CTMVRXEZLUKRSXG5CTMVRXEZLU';

    protected $signature = 'e2e:preparar';

    protected $description = 'Prepara a conta demo local para a suíte e2e (duas etapas e limpeza)';

    public function handle(): int
    {
        if (!app()->environment('local')) {
            $this->error('Disponível só em ambiente local.');

            return self::FAILURE;
        }

        DB::transaction(function (): void {
            $daDemo = fn () => User::query()->withoutGlobalScopes()->whereHas('conta', fn ($q) => $q->where('demo', true));

            $daDemo()->where('email', 'like', '%@e2e.invalid')->forceDelete();

            $daDemo()->where('email', 'dono@demo.local')->first()?->forceFill([
                'totp_segredo' => self::SEGREDO_TOTP_DEMO,
                'totp_confirmado_em' => now(),
                'totp_ultimo_passo' => null,
                'codigos_recuperacao' => [],
            ])->saveQuietly();

            $daDemo()->where('email', 'equipe@demo.local')->first()?->forceFill([
                'totp_segredo' => null,
                'totp_confirmado_em' => null,
                'totp_ultimo_passo' => null,
                'codigos_recuperacao' => null,
            ])->saveQuietly();
        });

        $this->info('Conta demo pronta para o e2e.');

        return self::SUCCESS;
    }
}
