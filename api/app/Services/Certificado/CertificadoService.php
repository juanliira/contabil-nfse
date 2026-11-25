<?php

declare(strict_types=1);

namespace App\Services\Certificado;

use App\Enums\Auditoria\AcaoAuditoriaEnum;
use App\Enums\Permissao\PapelEnum;
use App\Exceptions\BusinessException;
use App\Exceptions\Certificado\CertificadoInvalidoException;
use App\Exceptions\Certificado\CertificadoNaoEncontradoException;
use App\Exceptions\Certificado\LimiteRevelacaoCertificadoException;
use App\Mail\CertificadoVencendoMail;
use App\Models\Certificado;
use App\Models\Empresa;
use App\Models\User;
use App\Repositories\Certificado\Contracts\CertificadoRepositoryInterface;
use App\Services\Certificado\Contracts\CertificadoServiceInterface;
use App\Services\Midia\MidiaService;
use App\Support\Auditoria\EventoAuditoria;
use App\Support\Criptografia\CifraEnvelope;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Regras do certificado A1. Senha e arquivo em claro só existem na memória
 * desta classe; nada disso vai para log, auditoria, fila ou mensagem de erro.
 */
readonly class CertificadoService implements CertificadoServiceInterface
{
    public function __construct(
        private CertificadoRepositoryInterface $repositorio,
        private LeitorCertificado $leitor,
    ) {}

    public function ativo(Empresa $empresa): ?Certificado
    {
        return $this->repositorio->ativoDa($empresa);
    }

    public function enviar(User $autor, Empresa $empresa, UploadedFile $arquivo, #[\SensitiveParameter] string $senha): Certificado
    {
        $conteudo = (string) file_get_contents($arquivo->getRealPath());
        $dados = $this->leitor->ler($conteudo, $senha);

        if ($dados->cnpj !== $empresa->cnpj) {
            throw new CertificadoInvalidoException('O certificado não é desta empresa: o CNPJ do titular é diferente.');
        }

        if ($dados->validoAte->isPast()) {
            throw new CertificadoInvalidoException('O certificado está vencido.');
        }

        $cifrado = CifraEnvelope::daConfig()->cifrar($conteudo, $senha);
        [$arquivoCifrado, $senhaCifrada] = $cifrado['valores'];

        $caminho = "contas/{$empresa->conta_id}/empresas/{$empresa->id}/certificados/".Str::uuid().'.pfx.cifrado';
        $disco = Storage::disk(MidiaService::disco());
        if (!$disco->put($caminho, $arquivoCifrado)) {
            throw new BusinessException('Não foi possível guardar o certificado. Tente novamente.', 'CERTIFICADO_ARMAZENAMENTO_INDISPONIVEL', 503);
        }

        try {
            return $this->repositorio->substituir($empresa, [
                'arquivo_caminho' => $caminho,
                'senha_cifrada' => $senhaCifrada,
                'chave_dados_cifrada' => $cifrado['chaveCifrada'],
                'cnpj_titular' => $dados->cnpj,
                'titular' => $dados->titular,
                'emissor' => $dados->emissor,
                'numero_serie' => $dados->numeroSerie,
                'valido_de' => $dados->validoDe,
                'valido_ate' => $dados->validoAte,
                'enviado_por' => $autor->id,
            ]);
        } catch (\Throwable $e) {
            // Sem registro no banco, o arquivo cifrado não fica órfão no bucket.
            $disco->delete($caminho);

            throw $e;
        }
    }

    public function revelarSenha(User $autor, Empresa $empresa): string
    {
        $certificado = $this->exigirAtivo($empresa);
        $this->consumirLimite($autor);

        $senha = CifraEnvelope::daConfig()->decifrar($certificado->chave_dados_cifrada, $certificado->senha_cifrada);
        EventoAuditoria::registrar($certificado, AcaoAuditoriaEnum::CERTIFICADO_SENHA_REVELADA);

        return $senha;
    }

    public function baixar(User $autor, Empresa $empresa): array
    {
        $certificado = $this->exigirAtivo($empresa);
        $this->consumirLimite($autor);

        $cifrado = (string) Storage::disk(MidiaService::disco())->get($certificado->arquivo_caminho);
        $conteudo = CifraEnvelope::daConfig()->decifrar($certificado->chave_dados_cifrada, $cifrado);
        EventoAuditoria::registrar($certificado, AcaoAuditoriaEnum::CERTIFICADO_BAIXADO);

        return ['conteudo' => $conteudo, 'nomeArquivo' => "certificado-{$empresa->cnpj}.pfx"];
    }

    public function credencialParaAssinar(Empresa $empresa): CredencialCertificado
    {
        $certificado = $this->exigirAtivo($empresa);

        if ($certificado->valido_ate->isPast()) {
            throw new CertificadoInvalidoException('O certificado está vencido. Envie o certificado novo para voltar a emitir.');
        }

        $cifra = CifraEnvelope::daConfig();
        $conteudo = $cifra->decifrar($certificado->chave_dados_cifrada, (string) Storage::disk(MidiaService::disco())->get($certificado->arquivo_caminho));
        $senha = $cifra->decifrar($certificado->chave_dados_cifrada, $certificado->senha_cifrada);
        $credencial = $this->leitor->abrirParaAssinar($conteudo, $senha);
        unset($conteudo, $senha);

        if ($credencial->cnpj !== $empresa->cnpj) {
            throw new CertificadoInvalidoException('O certificado guardado não é desta empresa: o CNPJ do titular é diferente.');
        }

        EventoAuditoria::registrar($certificado, AcaoAuditoriaEnum::CERTIFICADO_USADO);

        return $credencial;
    }

    public function avisarVencimentos(): int
    {
        $marcos = (array) config('certificado.avisos_dias', [30, 15, 7, 0]);
        $avisados = 0;

        foreach ($this->repositorio->paraAvisarVencimento() as $certificado) {
            $dias = $certificado->diasParaVencer();
            // Marco mais próximo já alcançado (ex.: faltam 12 dias → marco 15).
            $marco = collect($marcos)->filter(fn (int $m) => $dias <= $m)->min();

            if ($marco === null || ($certificado->ultimo_aviso_dias !== null && $certificado->ultimo_aviso_dias <= $marco)) {
                continue;
            }

            foreach ($this->destinatarios($certificado->empresa) as $email) {
                Mail::to($email)->queue(new CertificadoVencendoMail(
                    empresa: $certificado->empresa->nomeExibicao(),
                    venceEm: $certificado->valido_ate->timezone(config('app.timezone'))->format('d/m/Y'),
                    dias: max($dias, 0),
                ));
            }

            $this->repositorio->marcarAviso($certificado, $marco);
            $avisados++;
        }

        return $avisados;
    }

    public function apagarSubstituidos(): int
    {
        $limite = now()->subDays((int) config('certificado.dias_para_apagar_substituido', 30));
        $apagados = 0;

        foreach ($this->repositorio->substituidosAntesDe($limite) as $certificado) {
            Storage::disk(MidiaService::disco())->delete($certificado->arquivo_caminho);
            $this->repositorio->apagar($certificado);
            $apagados++;
        }

        return $apagados;
    }

    public function recifrarComChaveNova(): int
    {
        $anterior = CifraEnvelope::daConfig('certificado.chave_mestra_anterior');
        $atual = CifraEnvelope::daConfig();
        $total = 0;

        foreach ($this->repositorio->todos() as $certificado) {
            $this->repositorio->trocarChaveCifrada($certificado, $anterior->recifrarChavePara($certificado->chave_dados_cifrada, $atual));
            $total++;
        }

        return $total;
    }

    private function exigirAtivo(Empresa $empresa): Certificado
    {
        return $this->repositorio->ativoDa($empresa) ?? throw new CertificadoNaoEncontradoException;
    }

    /** RN12: no máximo N revelações (senha ou download) por pessoa por hora. */
    private function consumirLimite(User $autor): void
    {
        $chave = "certificado-revelar:{$autor->id}";

        if (RateLimiter::tooManyAttempts($chave, (int) config('certificado.limite_revelacoes_por_hora', 10))) {
            throw new LimiteRevelacaoCertificadoException((int) ceil(RateLimiter::availableIn($chave) / 60));
        }

        RateLimiter::hit($chave, 3600);
    }

    /** Clientes ativos vinculados e o dono do escritório. @return list<string> */
    private function destinatarios(Empresa $empresa): array
    {
        $clientes = $empresa->usuarios()->withoutGlobalScopes()->where('status', 'ativo')->pluck('email');
        setPermissionsTeamId($empresa->conta_id);
        $donos = User::query()->withoutGlobalScopes()->where('conta_id', $empresa->conta_id)->where('status', 'ativo')
            ->role(PapelEnum::DONO->value)->pluck('email');

        return $clientes->merge($donos)->unique()->values()->all();
    }
}
