<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Data\Guia\SalvarGuiaData;
use App\Data\Nota\EmitirNotaData;
use App\Enums\Guia\TipoGuiaEnum;
use App\Enums\Nota\StatusNotaEnum;
use App\Integrations\Nfse\EmissorNfseFalso;
use App\Integrations\Nfse\EmissorNfseInterface;
use App\Models\Empresa;
use App\Models\User;
use App\Services\Certificado\Contracts\CertificadoServiceInterface;
use App\Services\Guia\GuiaService;
use App\Services\Nota\NotaFiscalService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/**
 * Popula a empresa fictícia do seed (Demo Sistemas) para ver o painel com movimento:
 * certificado autoassinado, seis meses de notas pelo emissor SIMULADO e guias.
 * Tudo fictício e só no ambiente local. O `e2e:preparar` apaga o que isto cria.
 */
class PopularDemoCommand extends Command
{
    private const string CNPJ_EMPRESA_DEMO = '11222333000181';

    private const string SENHA_CERTIFICADO = 'demo-local';

    /** Notas por mês, do mais antigo ao atual: o painel mostra uma carteira crescendo. */
    private const array NOTAS_POR_MES = [3, 4, 4, 5, 6, 7];

    private const array VALORES = ['1200.00', '2500.00', '3800.00', '4500.00', '1850.00', '6200.00', '2900.00'];

    /** Tomadores fictícios (CNPJ com dígitos válidos, gerados abaixo a partir da raiz). */
    private const array TOMADORES = [
        ['raiz' => '45123987', 'nome' => 'MERCADO BOM PRECO LTDA'],
        ['raiz' => '31555204', 'nome' => 'CONSTRUTORA HORIZONTE LTDA'],
        ['raiz' => '27901346', 'nome' => 'GRUPO SABER EDUCACAO LTDA'],
        ['raiz' => '19884025', 'nome' => 'CAFE CENTRAL LTDA'],
    ];

    protected $signature = 'demo:popular';

    protected $description = 'Popula a empresa demo (fictícia) com certificado, notas simuladas e guias, só no ambiente local';

    public function handle(): int
    {
        if (!app()->environment('local')) {
            $this->error('Disponível só em ambiente local.');

            return self::FAILURE;
        }

        // Só neste processo: emissor simulado, fila síncrona (o worker nunca pega estas notas)
        // e e-mail desligado. Conferido antes de emitir qualquer coisa.
        config(['queue.default' => 'sync', 'mail.default' => 'array', 'nfse.emissor' => 'falso']);
        app()->forgetInstance(EmissorNfseInterface::class);
        app()->instance(EmissorNfseInterface::class, new EmissorNfseFalso);
        if (!app(EmissorNfseInterface::class) instanceof EmissorNfseFalso) {
            $this->error('Recusado: o emissor não é o simulado.');

            return self::FAILURE;
        }

        $empresa = $this->empresaDemo();
        $dono = $empresa ? User::query()->withoutGlobalScopes()->where('conta_id', $empresa->conta_id)->where('email', 'dono@demo.local')->first() : null;
        if ($empresa === null || $dono === null) {
            $this->error('Empresa demo ou dono demo não encontrados. Rode `make install` (seed demo).');

            return self::FAILURE;
        }
        if ($empresa->notas()->where('status', StatusNotaEnum::AUTORIZADA)->exists()) {
            $this->warn('A empresa demo já tem notas. Para recomeçar: `php artisan e2e:preparar` e rode de novo.');

            return self::SUCCESS;
        }

        // Serviços resolvidos só agora, depois da troca do emissor: nenhum guarda o emissor real.
        $notas = app(NotaFiscalService::class);
        $guias = app(GuiaService::class);
        $certificados = app(CertificadoServiceInterface::class);
        auth()->setUser($dono);
        $this->garantirCertificado($certificados, $dono, $empresa);
        $emitidas = $this->emitirNotas($notas, $dono, $empresa->fresh());
        $this->criarGuias($guias, $dono, $empresa);

        $this->info("Empresa demo populada: {$emitidas} notas simuladas, certificado autoassinado e guias.");

        return self::SUCCESS;
    }

    private function empresaDemo(): ?Empresa
    {
        $contasDemo = DB::table('contas')->where('demo', true)->pluck('id');

        return Empresa::query()->withoutGlobalScopes()->whereIn('conta_id', $contasDemo)->where('cnpj', self::CNPJ_EMPRESA_DEMO)->first();
    }

    /** Certificado autoassinado com o CNPJ da empresa demo no CN, como o do e2e. */
    private function garantirCertificado(CertificadoServiceInterface $certificados, User $dono, Empresa $empresa): void
    {
        if ($empresa->certificadoAtivo()->exists()) {
            return;
        }

        $pasta = storage_path('app/tmp-demo-'.Str::random(8));
        mkdir($pasta, 0700, true);
        try {
            Process::run(['openssl', 'req', '-x509', '-newkey', 'rsa:2048', '-nodes', '-keyout', "{$pasta}/k.pem", '-out', "{$pasta}/c.pem", '-days', '365', '-subj', '/CN=DEMO SISTEMAS:'.self::CNPJ_EMPRESA_DEMO])->throw();
            Process::env(['SENHA_PFX' => self::SENHA_CERTIFICADO])
                ->run(['openssl', 'pkcs12', '-export', '-inkey', "{$pasta}/k.pem", '-in', "{$pasta}/c.pem", '-out', "{$pasta}/a1.pfx", '-passout', 'env:SENHA_PFX'])->throw();
            $certificados->enviar($dono, $empresa, new UploadedFile("{$pasta}/a1.pfx", 'demo.pfx', 'application/x-pkcs12', null, true), self::SENHA_CERTIFICADO);
        } finally {
            array_map('unlink', glob("{$pasta}/*") ?: []);
            rmdir($pasta);
        }
    }

    private function emitirNotas(NotaFiscalService $notas, User $dono, Empresa $empresa): int
    {
        $hoje = CarbonImmutable::now((string) config('app.timezone'))->startOfDay();
        $total = 0;
        foreach (self::NOTAS_POR_MES as $i => $quantas) {
            $mes = $hoje->startOfMonth()->subMonths(count(self::NOTAS_POR_MES) - 1 - $i);
            for ($n = 0; $n < $quantas; $n++) {
                // Dias espalhados no mês, nunca depois de hoje (competência futura é recusada).
                $dia = $mes->addDays(2 + $n * 4);
                $competencia = $dia->greaterThan($hoje) ? $hoje : $dia;
                $tomador = self::TOMADORES[($i + $n) % count(self::TOMADORES)];
                $notas->emitir($dono, $empresa, new EmitirNotaData(
                    referencia: (string) Str::uuid(),
                    tomador: ['documento' => $this->cnpj($tomador['raiz']), 'nome' => $tomador['nome'], 'email' => null, 'endereco' => null],
                    atividadeId: null,
                    valor: self::VALORES[($i * 3 + $n) % count(self::VALORES)],
                    descricao: 'Desenvolvimento de software sob encomenda. Nota de demonstração, sem valor fiscal.',
                    competencia: $competencia,
                    issRetido: false,
                    obra: null,
                ));
                $total++;
            }
        }

        return $total;
    }

    /** DAS de setembro pago, ISS de outubro pago, DAS de outubro atrasado e o de novembro a vencer. */
    private function criarGuias(GuiaService $guias, User $dono, Empresa $empresa): void
    {
        $mes = CarbonImmutable::now((string) config('app.timezone'))->startOfMonth();
        $pdf = storage_path('app/tmp-demo-guia.pdf');
        $lista = [
            [TipoGuiaEnum::DAS, $mes->subMonths(2), '1284.40', true],
            [TipoGuiaEnum::ISS, $mes->subMonth(), '412.75', true],
            [TipoGuiaEnum::DAS, $mes->subMonth(), '1532.18', false],
            [TipoGuiaEnum::DAS, $mes, '1980.60', false],
        ];
        try {
            foreach ($lista as [$tipo, $competencia, $valor, $paga]) {
                file_put_contents($pdf, "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n");
                $vencimento = $competencia->addMonth()->day($tipo === TipoGuiaEnum::ISS ? 10 : 20);
                $guia = $guias->criar($dono, $empresa, new SalvarGuiaData($tipo, $competencia, $vencimento, $valor, null), new UploadedFile($pdf, 'guia.pdf', 'application/pdf', null, true));
                if ($paga) {
                    $guias->marcarPaga($dono, $empresa, $guia->id, $vencimento->subDays(2));
                }
            }
        } finally {
            @unlink($pdf);
        }
    }

    /** CNPJ com os dois dígitos verificadores a partir da raiz de 8 dígitos (filial 0001). */
    private function cnpj(string $raiz): string
    {
        $base = $raiz.'0001';
        foreach ([[5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2], [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]] as $pesos) {
            $soma = 0;
            foreach ($pesos as $i => $peso) {
                $soma += (int) $base[$i] * $peso;
            }
            $resto = $soma % 11;
            $base .= $resto < 2 ? '0' : (string) (11 - $resto);
        }

        return $base;
    }
}
