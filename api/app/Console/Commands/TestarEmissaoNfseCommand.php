<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Exceptions\BusinessException;
use App\Exceptions\NotFoundException;
use App\Integrations\Assinatura\AssinadorXmlInterface;
use App\Integrations\Nfse\EmissorNfseInterface;
use App\Integrations\Nfse\ResultadoEmissao;
use App\Integrations\Nfse\SefinNacional\SefinNacionalEmissor;
use App\Integrations\Nfse\SituacaoConsultaDpsEnum;
use App\Integrations\Nfse\SituacaoEmissaoEnum;
use App\Models\Atividade;
use App\Models\Empresa;
use App\Services\Certificado\Contracts\CertificadoServiceInterface;
use App\Services\Nfse\Dps\DadosDps;
use App\Services\Nfse\Dps\EnderecoDps;
use App\Services\Nfse\Dps\ObraDps;
use App\Services\Nfse\Dps\TomadorDps;
use App\Services\Nfse\DpsAssinada;
use App\Services\Nfse\EmissaoDpsService;
use App\Services\Nfse\LeitorXmlNfse;
use App\Services\Nfse\NumeracaoDps;
use App\Support\Fiscal\Cnpj;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Teste ponta a ponta com a Sefin. Fala sempre com a Sefin de verdade, mesmo com
 * NFSE_EMISSOR=falso no .env (esse é o propósito do comando); nos testes, o emissor
 * vem do container.
 *
 * Sem `--enviar` é um ensaio: monta a DPS, valida no XSD do ambiente, assina com o A1
 * e só CONSULTA (convênio do município no ADN e se o número de DPS já existe na Sefin).
 * Não envia nem gasta número. Na produção o comando só faz o ensaio: a nota de verdade
 * sai pela tela de emissão. `--enviar` só na produção restrita, onde a nota não vale.
 */
class TestarEmissaoNfseCommand extends Command
{
    protected $signature = 'nfse:testar-emissao
        {empresa : ID da empresa}
        {--percentual-simples= : Percentual aproximado dos tributos do Simples (alíquota efetiva), ex.: 6.00}
        {--valor=1.00 : Valor do serviço}
        {--descricao= : Descrição do serviço (padrão: texto de teste)}
        {--tomador-documento= : CNPJ ou CPF do tomador (sem tomador se omitido)}
        {--tomador-nome= : Nome do tomador (obrigatório com documento)}
        {--obra-cno= : CNO da obra (serviços de construção)}
        {--obra-endereco-da-empresa : Sem CNO, usa o endereço da empresa como endereço da obra (só para teste)}
        {--enviar : Envia de verdade (só na produção restrita)}
        {--mostrar-xml : Mostra a DPS assinada e o XML da NFS-e}';

    protected $description = 'Ensaia a emissão na Sefin Nacional (produção ou restrita) e, na restrita, emite uma NFS-e de teste';

    public function handle(NumeracaoDps $numeracao, CertificadoServiceInterface $certificados, AssinadorXmlInterface $assinador, LeitorXmlNfse $leitor): int
    {
        $emissor = app()->runningUnitTests() ? app(EmissorNfseInterface::class) : new SefinNacionalEmissor;
        $emissao = new EmissaoDpsService($certificados, $assinador, $emissor, $leitor);

        $empresa = Empresa::query()->withoutGlobalScopes()->find((int) $this->argument('empresa'));
        $problema = $this->problema($empresa) ?? ($certificados->ativo($empresa) === null ? 'A empresa não tem certificado A1 ativo.' : null);

        if ($problema !== null) {
            $this->error($problema);

            return self::FAILURE;
        }

        /** @var Empresa $empresa */
        $atividade = $empresa->atividades()->withoutGlobalScopes()->orderByDesc('padrao')->orderBy('id')->firstOrFail();
        $obra = $this->obra($empresa);

        if ($obra === null && in_array($atividade->codigo_tributacao_nacional, (array) config('nfse.servicos_com_obra'), true)) {
            $this->error('Serviço de construção: a Sefin exige a obra (E0370). Informe --obra-cno ou --obra-endereco-da-empresa.');

            return self::FAILURE;
        }
        $enviar = (bool) $this->option('enviar');

        // Consulta (só leitura) ao ADN do ambiente, com o A1: também prova o certificado na mTLS.
        try {
            $adere = $emissao->municipioEmiteNoNacional($empresa);
        } catch (BusinessException|NotFoundException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        if ($adere === false) {
            $this->error("O município {$empresa->municipio_nome} ({$empresa->municipio_ibge}) não emite pelo Emissor Nacional (convênio no ADN): a Sefin recusaria com E0039. Nada foi enviado.");

            return self::FAILURE;
        }
        $adere === true
            ? $this->info("Município confirmado no Emissor Nacional (consulta ao ADN de {$empresa->ambiente_emissao->rotulo()}).")
            : $this->warn('O ADN não confirmou o convênio do município (sem resposta ou formato desconhecido). Confira no portal antes de emitir.');

        // Sem envio, o número só é mostrado: reservar gastaria um número à toa.
        $numero = $enviar ? $numeracao->reservar($empresa) : ['serie' => $empresa->serie_dps, 'numero' => $empresa->proximo_numero_dps];

        try {
            $dados = $this->dados($empresa, $atividade, $numero, $obra);
            $this->resumo($empresa, $dados);
            $dps = $emissao->assinar($empresa, $dados);
        } catch (BusinessException|NotFoundException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("DPS montada, validada no XSD e assinada: {$dps->id}");
        if ($this->option('mostrar-xml')) {
            $this->line($dps->xml);
        }

        if (!$enviar) {
            return $this->conferirNumeroNaSefin($emissor, $empresa, $dps);
        }

        $resultado = $emissao->enviar($dps);
        if ($resultado->situacao === SituacaoEmissaoEnum::INCERTA) {
            $this->warn('Sem resposta conclusiva ('.$resultado->motivoIncerteza.'). Consultando a DPS antes de qualquer reenvio (RN4)...');
            $resultado = $emissao->reconciliar($dps) ?? $resultado;
        }

        $this->relatar($resultado);

        if ($resultado->autorizada()) {
            $consulta = $emissao->reconciliar($dps);
            $this->line('Consulta da DPS de volta: '.($consulta?->chaveAcesso === $resultado->chaveAcesso ? 'confere com a chave recebida.' : 'não confirmou a chave (ver acima).'));
        }

        return $resultado->autorizada() ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Fim do ensaio: pergunta à Sefin do ambiente se este número de DPS já existe. A resposta
     * confirma endereço e certificado; um número já usado (por outro sistema, por exemplo)
     * seria recusado como duplicado na primeira emissão de verdade.
     */
    private function conferirNumeroNaSefin(EmissorNfseInterface $emissor, Empresa $empresa, DpsAssinada $dps): int
    {
        $situacao = $emissor->consultarDps($dps->id, $dps->ambiente, $dps->credencial)->situacao;

        if ($situacao === SituacaoConsultaDpsEnum::GEROU_NFSE) {
            $this->error("A Sefin já tem uma NFS-e para a DPS {$dps->id} (série {$empresa->serie_dps}, número {$empresa->proximo_numero_dps}). "
                .'Outro sistema usou esta série. Troque a série da DPS da empresa antes de emitir. Nada foi enviado.');

            return self::FAILURE;
        }

        $situacao === SituacaoConsultaDpsEnum::NAO_ENCONTRADA
            ? $this->info("Sefin de {$dps->ambiente->rotulo()} respondeu: o número está livre. Endereço e certificado aceitos.")
            : $this->warn('A Sefin não respondeu à consulta do número. Tente de novo antes da emissão de verdade.');

        $this->warn($dps->ambiente === AmbienteEmissaoEnum::PRODUCAO
            ? 'Ensaio concluído, nada foi enviado. A nota de verdade sai pela tela de emissão.'
            : 'Nada foi enviado. Rode de novo com --enviar para emitir na produção restrita.');

        return $situacao === SituacaoConsultaDpsEnum::SEM_RESPOSTA ? self::FAILURE : self::SUCCESS;
    }

    private function problema(?Empresa $empresa): ?string
    {
        return match (true) {
            $empresa === null => 'Empresa não encontrada.',
            $empresa->ambiente_emissao === AmbienteEmissaoEnum::PRODUCAO && $this->option('enviar') => 'Na produção este comando só ensaia (sem --enviar): a nota de verdade sai pela tela de emissão.',
            $empresa->municipio_ibge === null => 'A empresa não tem município (código IBGE).',
            !$empresa->atividades()->withoutGlobalScopes()->exists() => 'A empresa não tem atividade cadastrada.',
            !is_numeric($this->option('percentual-simples')) => 'Informe --percentual-simples (alíquota efetiva do Simples, ex.: 6.00).',
            !is_numeric($this->option('valor')) || (float) $this->option('valor') <= 0 => 'Valor inválido.',
            $this->option('tomador-documento') !== null && blank($this->option('tomador-nome')) => 'Com --tomador-documento, informe também --tomador-nome.',
            $this->option('obra-endereco-da-empresa') && blank($empresa->endereco['cep'] ?? null) => 'A empresa não tem endereço completo para usar como endereço da obra.',
            default => null,
        };
    }

    /** @param  array{serie: string, numero: int}  $numero */
    private function dados(Empresa $empresa, Atividade $atividade, array $numero, ?ObraDps $obra): DadosDps
    {
        $fuso = (string) config('app.timezone');
        // dhEmi não pode passar da hora de processamento da Sefin (E0008): um minuto de folga para relógio adiantado.
        $agora = CarbonImmutable::now($fuso)->subSeconds((int) config('nfse.folga_dh_emissao_segundos', 60));
        $documento = (string) Cnpj::limpar($this->option('tomador-documento'));

        return new DadosDps(
            ambiente: $empresa->ambiente_emissao,
            emitidaEm: $agora,
            competencia: $agora->toDateString(),
            serie: $numero['serie'],
            numero: $numero['numero'],
            municipioEmissor: (string) $empresa->municipio_ibge,
            cnpjPrestador: $empresa->cnpj,
            inscricaoMunicipal: $empresa->inscricao_municipal,
            municipioPrestacao: (string) $empresa->municipio_ibge,
            codigoTributacaoNacional: $atividade->codigo_tributacao_nacional,
            codigoNbs: $atividade->nbs,
            descricao: (string) ($this->option('descricao') ?: 'Nota de teste de integração, sem valor fiscal.'),
            valorServico: number_format((float) $this->option('valor'), 2, '.', ''),
            issRetido: false,
            percentualTributosSimples: number_format((float) $this->option('percentual-simples'), 2, '.', ''),
            tomador: $documento !== '' ? new TomadorDps($documento, (string) $this->option('tomador-nome')) : null,
            obra: $obra,
        );
    }

    private function obra(Empresa $empresa): ?ObraDps
    {
        if (!blank($this->option('obra-cno'))) {
            return new ObraDps(cno: preg_replace('/\D/', '', (string) $this->option('obra-cno')));
        }

        if (!$this->option('obra-endereco-da-empresa')) {
            return null;
        }

        $e = (array) $empresa->endereco;

        return new ObraDps(endereco: new EnderecoDps(
            (string) $empresa->municipio_ibge,
            preg_replace('/\D/', '', (string) $e['cep']),
            (string) ($e['logradouro'] ?? ''),
            (string) (($e['numero'] ?? '') ?: 'S/N'),
            (string) ($e['bairro'] ?? ''),
            $e['complemento'] ?? null,
        ));
    }

    private function resumo(Empresa $empresa, DadosDps $dados): void
    {
        $this->table(['Campo', 'Valor'], [
            ['Ambiente', $dados->ambiente->rotulo()],
            ['Prestador', "{$empresa->razao_social} ({$empresa->cnpj})"],
            ['Município', "{$empresa->municipio_nome} ({$dados->municipioEmissor})"],
            ['Série / número', "{$dados->serie} / {$dados->numero}"],
            ['Serviço', $dados->codigoTributacaoNacional.($dados->codigoNbs ? " · NBS {$dados->codigoNbs}" : '')],
            ['Valor', $dados->valorServico],
            ['Tomador', $dados->tomador?->nome ?? 'não informado'],
            ['Obra', $dados->obra === null ? 'não se aplica' : ($dados->obra->cno !== null ? "CNO {$dados->obra->cno}" : 'endereço informado')],
        ]);
    }

    private function relatar(ResultadoEmissao $resultado): void
    {
        match ($resultado->situacao) {
            SituacaoEmissaoEnum::AUTORIZADA => $this->info("Autorizada. Chave de acesso: {$resultado->chaveAcesso}"),
            SituacaoEmissaoEnum::INCERTA => $this->warn('Continua incerta: '.$resultado->motivoIncerteza.' Não reenvie sem consultar a DPS de novo.'),
            default => $this->error(ucfirst($resultado->situacao->value).'.'),
        };

        foreach ([...$resultado->erros, ...$resultado->alertas] as $erro) {
            $this->line("  {$erro->codigo}: {$erro->descricao}".($erro->complemento ? " ({$erro->complemento})" : ''));
        }

        if ($this->option('mostrar-xml') && $resultado->xmlNfse !== null) {
            $this->line($resultado->xmlNfse);
        }
    }
}
