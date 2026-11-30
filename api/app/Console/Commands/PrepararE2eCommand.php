<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Integrations\Nfse\EmissorNfseFalso;
use App\Integrations\Nfse\EmissorNfseInterface;
use App\Models\Certificado;
use App\Models\Documento;
use App\Models\Empresa;
use App\Models\Guia;
use App\Models\NotaFiscal;
use App\Models\Tomador;
use App\Models\User;
use App\Services\Midia\MidiaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

/**
 * Deixa a conta de demonstração no estado que a suíte e2e espera, antes e
 * depois de rodar. Só em ambiente local e só em contas `demo`:
 * - apaga usuários convidados pela suíte (e-mail `@e2e.invalid`), empresas que ela
 *   cadastrou (razão social "E2E ..."), o certificado, as notas e os tomadores da
 *   empresa fictícia do seed.
 *   Empresas cadastradas à mão na conta demo ficam intactas;
 * - `dono@demo.local` fica com duas etapas ativas e a chave fixa abaixo
 *   (a mesma de `web/e2e/helpers.ts`), para a suíte gerar o código;
 * - `equipe@demo.local` fica sem duas etapas, para a suíte ativar pela tela.
 */
class PrepararE2eCommand extends Command
{
    /** Chave pública de propósito: vale só para a conta demo local. */
    public const string SEGREDO_TOTP_DEMO = 'KRSXG5CTMVRXEZLUKRSXG5CTMVRXEZLU';

    /** Empresa fictícia do DemoSeeder, a única cujo certificado a suíte troca. */
    private const string CNPJ_EMPRESA_DEMO = '11222333000181';

    protected $signature = 'e2e:preparar';

    protected $description = 'Prepara a conta demo local para a suíte e2e (duas etapas e limpeza)';

    public function handle(): int
    {
        if (!app()->environment('local')) {
            $this->error('Disponível só em ambiente local.');

            return self::FAILURE;
        }

        // A suíte emite e cancela notas: com o emissor real, isso iria para a Sefin.
        // Vale o emissor efetivo do contêiner, não só o texto do .env.
        if (!app(EmissorNfseInterface::class) instanceof EmissorNfseFalso) {
            $this->error('Recusado: o emissor de NFS-e não é o simulado. Ponha NFSE_EMISSOR=falso no .env da API antes do e2e.');

            return self::FAILURE;
        }

        DB::transaction(function (): void {
            $daDemo = fn () => User::query()->withoutGlobalScopes()->whereHas('conta', fn ($q) => $q->where('demo', true));

            $daDemo()->where('email', 'like', '%@e2e.invalid')->eachById(fn (User $usuario) => $usuario->forceDelete());

            // Só o que a própria suíte cria ou usa: a empresa fictícia do seed e as empresas "E2E".
            // Nunca uma empresa cadastrada à mão na conta demo (ela pode ter certificado real).
            $contasDemo = DB::table('contas')->where('demo', true)->pluck('id');
            $empresasDaSuite = Empresa::query()->withoutGlobalScopes()
                ->whereIn('conta_id', $contasDemo)
                ->where(fn ($q) => $q->where('cnpj', self::CNPJ_EMPRESA_DEMO)->orWhere('razao_social', 'like', 'E2E %'))
                ->pluck('id');

            // Notas que a suíte emitiu (emissor falso, sem valor fiscal): XML, PDF e evento no bucket também.
            NotaFiscal::query()->withoutGlobalScopes()->whereIn('empresa_id', $empresasDaSuite)->get()
                ->each(function (NotaFiscal $n): void {
                    Storage::disk(MidiaService::disco())->deleteDirectory("contas/{$n->conta_id}/empresas/{$n->empresa_id}/notas/{$n->id}");
                    $n->delete();
                });
            Tomador::query()->withoutGlobalScopes()->whereIn('empresa_id', $empresasDaSuite)->delete();

            // Guias e documentos que a suíte subiu, com os arquivos do bucket.
            foreach ([Guia::class, Documento::class] as $modelo) {
                $modelo::query()->withoutGlobalScopes()->whereIn('empresa_id', $empresasDaSuite)->get()
                    ->each(function ($registro): void {
                        Storage::disk(MidiaService::disco())->delete($registro->arquivo_caminho);
                        $registro->delete();
                    });
            }

            Certificado::query()->withoutGlobalScopes()->whereIn('empresa_id', $empresasDaSuite)->get()
                ->each(function (Certificado $c): void {
                    Storage::disk(MidiaService::disco())->delete($c->arquivo_caminho);
                    $c->delete();
                });
            Empresa::query()->withoutGlobalScopes()->whereIn('conta_id', $contasDemo)->where('razao_social', 'like', 'E2E %')->delete();
            DB::table('textos_descricao')->whereIn('conta_id', $contasDemo)->where('titulo', 'like', 'E2E %')->delete();

            $dono = $daDemo()->where('email', 'dono@demo.local')->first();
            $dono?->forceFill([
                'totp_segredo' => self::SEGREDO_TOTP_DEMO,
                'totp_confirmado_em' => now(),
                'totp_ultimo_passo' => null,
                'codigos_recuperacao' => [],
            ])->saveQuietly();
            // Uma rodada que falhou no meio pode ter somado códigos errados; a próxima começa do zero
            // (mesma chave do LoginService). Só o dono da conta demo local.
            if ($dono !== null) {
                RateLimiter::clear("duas-etapas:{$dono->id}");
            }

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
