<?php

declare(strict_types=1);

namespace App\Services\Nota;

use App\Data\Nota\EmitirNotaData;
use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Enums\Empresa\RegimeTributarioEnum;
use App\Enums\Nota\StatusNotaEnum;
use App\Enums\Nota\TipoEventoNotaEnum;
use App\Enums\Nota\TipoTomadorEnum;
use App\Exceptions\Nota\DadosNotaInvalidosException;
use App\Exceptions\Nota\EmpresaNaoPodeEmitirException;
use App\Exceptions\Nota\NotaNaoEncontradaException;
use App\Exceptions\Nota\OperacaoNotaEmAndamentoException;
use App\Exceptions\Nota\TransicaoInvalidaException;
use App\Jobs\Nota\EmitirNotaJob;
use App\Models\Atividade;
use App\Models\Empresa;
use App\Models\NotaFiscal;
use App\Models\User;
use App\Repositories\Empresa\Contracts\EmpresaRepositoryInterface;
use App\Repositories\Nota\Contracts\NotaFiscalRepositoryInterface;
use App\Repositories\Nota\Contracts\TomadorRepositoryInterface;
use App\Services\Empresa\Contracts\EmpresaServiceInterface;
use App\Services\Fiscal\CalculadoraSimples;
use App\Services\Fiscal\EstimativaImposto;
use App\Services\Midia\MidiaService;
use App\Services\Nfse\ContextoEmissao;
use App\Services\Nfse\Dps\IdentificadorDps;
use App\Services\Nota\Contracts\NotaFiscalServiceInterface;
use App\Support\Fiscal\Cnpj;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use ZipStream\ZipStream;

readonly class NotaFiscalService implements NotaFiscalServiceInterface
{
    public function __construct(
        private NotaFiscalRepositoryInterface $notas,
        private TomadorRepositoryInterface $tomadores,
        private EmpresaRepositoryInterface $empresas,
        private EmpresaServiceInterface $empresaService,
        private ReceitaBrutaService $receita,
        private CalculadoraSimples $calculadora,
        private DocumentosNotaService $documentos,
    ) {}

    public function emitir(User $autor, Empresa $empresa, EmitirNotaData $dados): array
    {
        return $this->registrar($autor, $empresa, $dados, null);
    }

    public function substituir(User $autor, Empresa $empresa, int $notaId, EmitirNotaData $dados, string $codigoMotivo, string $motivo): array
    {
        if (($existente = $this->notas->porReferencia($empresa, $dados->referencia)) !== null) {
            return ['nota' => $existente, 'criada' => false];
        }

        $original = $this->notas->buscarDaEmpresa($empresa, $notaId);
        if ($original->status !== StatusNotaEnum::AUTORIZADA) {
            throw new TransicaoInvalidaException($original->status, StatusNotaEnum::SUBSTITUIDA);
        }

        return $this->registrar($autor, $empresa, $dados, [
            'nota_id' => $original->id,
            'chave' => $original->chave_acesso,
            'codigo' => $codigoMotivo,
            'motivo' => $motivo,
        ]);
    }

    /**
     * @param  ?array{nota_id: int, chave: ?string, codigo: string, motivo: string}  $substituicao
     * @return array{nota: NotaFiscal, criada: bool}
     */
    private function registrar(User $autor, Empresa $empresa, EmitirNotaData $dados, ?array $substituicao): array
    {
        if (($existente = $this->notas->porReferencia($empresa, $dados->referencia)) !== null) {
            return ['nota' => $existente, 'criada' => false];
        }

        $atividade = $this->validarPedido($empresa, $dados);
        $estimativa = $this->estimar($empresa, $dados->valor, $dados->competencia);
        if ($empresa->ambiente_emissao === AmbienteEmissaoEnum::PRODUCAO && $estimativa->acimaDoLimite) {
            throw new DadosNotaInvalidosException('Revise o enquadramento da empresa antes de emitir. O RBT12 estimado está fora da faixa atendida pelo sistema.');
        }

        try {
            $nota = DB::transaction(fn (): NotaFiscal => $this->criar($autor, $empresa, $atividade, $dados, $estimativa, $substituicao));
        } catch (UniqueConstraintViolationException|OperacaoNotaEmAndamentoException|TransicaoInvalidaException $e) {
            // Duplo clique simultâneo: a outra requisição venceu no índice único (RN3).
            $vencedora = $this->notas->porReferencia($empresa, $dados->referencia);
            if ($vencedora === null) {
                throw $e;
            }

            return ['nota' => $vencedora, 'criada' => false];
        }

        return ['nota' => $nota, 'criada' => true];
    }

    public function validarPedido(Empresa $empresa, EmitirNotaData $dados): Atividade
    {
        $this->exigirConfiguracao($empresa);
        if ($empresa->ambiente_emissao === AmbienteEmissaoEnum::PRODUCAO && $dados->municipioPrestacaoIbge === null) {
            throw new DadosNotaInvalidosException('Informe o município da prestação para emitir em produção.');
        }
        // A13: antes de gastar número, como as outras regras da Sefin.
        if (!Cnpj::aceitoNoAmbiente($empresa->ambiente_emissao->value)
            && (Cnpj::alfanumerico($empresa->cnpj) || Cnpj::alfanumerico($dados->tomador['documento'] ?? null))) {
            throw new DadosNotaInvalidosException('A Receita ainda não aceita CNPJ com letras neste ambiente de emissão. A nota não foi emitida.');
        }
        $atividade = $this->atividade($empresa, $dados->atividadeId);
        $this->validarRegrasDaSefin($atividade, $dados);

        return $atividade;
    }

    public function listar(Empresa $empresa, array $filtros, int $pagina, int $porPagina): LengthAwarePaginator
    {
        return $this->notas->listar($empresa, $filtros, $pagina, $porPagina);
    }

    public function listarVisiveis(User $usuario, array $filtros, int $pagina, int $porPagina): LengthAwarePaginator
    {
        return $this->notas->listarDasEmpresas($this->empresas->idsVisiveis($usuario), $filtros, $pagina, $porPagina);
    }

    public function prepararZip(Empresa $empresa, AmbienteEmissaoEnum $ambiente, CarbonImmutable $de, CarbonImmutable $ate, int $apos): array
    {
        $limite = max(1, (int) config('nfse.zip_limite_notas', 1000));
        $notas = $this->notas->comDocumentosNoPeriodo($empresa, $ambiente, $de, $ate, $apos, $limite + 1);
        $itens = $notas->take($limite);

        return ['itens' => $itens, 'proximo' => $notas->count() > $limite ? $itens->last()->id : null];
    }

    public function escreverZip(Collection $notas, ?int $proximo, $saida): void
    {
        $zip = new ZipStream(outputStream: $saida, sendHttpHeaders: false, defaultEnableZeroHeader: false);
        $disco = Storage::disk(MidiaService::disco());
        $pendencias = [];
        if ($proximo !== null) {
            $pendencias[] = 'O período excedeu o limite deste ZIP. Na tela de notas, escolha Baixar próximo ZIP.';
        }

        foreach ($notas as $nota) {
            $nome = $nota->competencia->format('Y-m').'/'.pathinfo($this->documentos->nomeArquivo($nota, 'x'), PATHINFO_FILENAME).'-'.$nota->status->value.'-'.$nota->id;
            if (($xml = $this->documentos->xml($nota)) !== null) {
                $zip->addFile("{$nome}.xml", $xml);
            } else {
                $pendencias[] = "XML indisponível: {$nome}.xml";
            }
            // Só o PDF já guardado: gerar centenas aqui travaria a requisição.
            if ($nota->pdf_caminho !== null && ($pdf = $disco->get($nota->pdf_caminho)) !== null) {
                $zip->addFile("{$nome}.pdf", $pdf);
            } else {
                $pendencias[] = "PDF indisponível: {$nome}.pdf";
            }

            if ($nota->status === StatusNotaEnum::CANCELADA) {
                $caminho = $nota->evento_cancelamento_caminho;
                if ($caminho !== null && ($xmlEvento = $disco->get($caminho)) !== null) {
                    $zip->addFile("{$nome}-evento-cancelamento.xml", $xmlEvento);
                } else {
                    $pendencias[] = "XML de cancelamento indisponível: {$nome}-evento-cancelamento.xml";
                }
            } elseif ($nota->status === StatusNotaEnum::SUBSTITUIDA) {
                $caminho = $nota->evento_substituicao_caminho;
                if ($caminho !== null && ($xmlEvento = $disco->get($caminho)) !== null) {
                    $zip->addFile("{$nome}-evento-substituicao.xml", $xmlEvento);
                } else {
                    $pendencias[] = "XML oficial de substituição indisponível: {$nome}-evento-substituicao.xml";
                }
            }
            if ($nota->eventos->isNotEmpty()) {
                $eventos = $nota->eventos->map(fn ($evento) => [
                    'tipo' => $evento->tipo->value,
                    'em' => $evento->created_at->toIso8601String(),
                    'substitutaId' => $evento->detalhe['substituta'] ?? null,
                ]);
                $zip->addFile("{$nome}-eventos.json", $eventos->toJson(JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            }
        }

        if ($pendencias !== []) {
            $zip->addFile('PENDENCIAS.txt', "Exportação parcial.\n\n".implode("\n", $pendencias)."\n");
        }

        $zip->finish();
    }

    public function buscar(Empresa $empresa, int $id): NotaFiscal
    {
        return $this->notas->buscarDaEmpresa($empresa, $id)->load(['eventos.autor']);
    }

    public function xml(Empresa $empresa, int $id): array
    {
        $nota = $this->notas->buscarDaEmpresa($empresa, $id);

        return [
            'conteudo' => $this->documentos->xml($nota) ?? throw new NotaNaoEncontradaException,
            'nomeArquivo' => $this->documentos->nomeArquivo($nota, 'xml'),
        ];
    }

    public function pdf(Empresa $empresa, int $id): array
    {
        $nota = $this->notas->buscarDaEmpresa($empresa, $id);

        return [
            'conteudo' => $this->documentos->pdf($nota) ?? throw new NotaNaoEncontradaException,
            'nomeArquivo' => $this->documentos->nomeArquivo($nota, 'pdf'),
        ];
    }

    public function estimar(Empresa $empresa, string $valor, ?CarbonImmutable $competencia): EstimativaImposto
    {
        $competencia ??= CarbonImmutable::now((string) config('app.timezone'));

        return $this->calculadora->estimar(
            $empresa->anexo_simples ?? throw new DadosNotaInvalidosException('Configure o anexo do Simples Nacional antes de calcular a estimativa.'),
            $this->receita->dozeMeses($empresa, $competencia),
            $valor,
            $competencia,
        );
    }

    public function tomadoresRecentes(Empresa $empresa, ?string $busca): Collection
    {
        $tomadores = $this->tomadores->recentes($empresa, $busca, 8);
        $ultimas = $this->notas->ultimaPorTomador($empresa, $tomadores->pluck('id')->all());

        return $tomadores->each(fn ($t) => $t->setRelation('ultimaNota', $ultimas->get($t->id)));
    }

    /** @param  ?array{nota_id: int, chave: ?string, codigo: string, motivo: string}  $substituicao */
    private function criar(User $autor, Empresa $empresa, Atividade $atividade, EmitirNotaData $dados, EstimativaImposto $estimativa, ?array $substituicao): NotaFiscal
    {
        // Cancelamento e substituição reservam a mesma nota original.
        if ($substituicao !== null) {
            $original = $this->notas->travar($substituicao['nota_id']) ?? throw new NotaNaoEncontradaException;
            if ($original->status !== StatusNotaEnum::AUTORIZADA) {
                throw new TransicaoInvalidaException($original->status, StatusNotaEnum::SUBSTITUIDA);
            }
            if ($original->cancelamento_pendente !== null || $this->notas->temSubstitutaEmAndamento($original)) {
                throw new OperacaoNotaEmAndamentoException;
            }
            if ($original->ambiente !== $empresa->ambiente_emissao || $original->dados_fiscais['cnpj_prestador'] !== $empresa->cnpj) {
                throw new DadosNotaInvalidosException('A substituição exige o mesmo ambiente e prestador da nota original.');
            }
        }

        // RN2: a linha da empresa fica travada até o commit; o número sai junto com a nota.
        ['serie' => $serie, 'numero' => $numero] = $this->empresas->reservarNumeroDps($empresa);
        $tomador = $dados->tomador === null ? null : $this->tomadores->salvarUso($empresa, [
            'tipo' => TipoTomadorEnum::doDocumento($dados->tomador['documento'])->value,
            ...$dados->tomador,
        ]);

        $nota = $this->notas->criar([
            'conta_id' => $empresa->conta_id,
            'empresa_id' => $empresa->id,
            'tomador_id' => $tomador?->id,
            'atividade_id' => $atividade->id,
            'referencia' => $dados->referencia,
            'status' => StatusNotaEnum::PROCESSANDO,
            'ambiente' => $empresa->ambiente_emissao,
            'serie_dps' => $serie,
            'numero_dps' => $numero,
            'id_dps' => IdentificadorDps::de((string) $empresa->municipio_ibge, $empresa->cnpj, $serie, $numero),
            'competencia' => $dados->competencia->toDateString(),
            'valor_servico' => $dados->valor,
            'descricao' => $dados->descricao,
            'iss_retido' => $dados->issRetido,
            'aliquota_efetiva' => $estimativa->aliquotaEfetiva,
            'imposto_estimado' => $estimativa->imposto,
            'dados_fiscais' => [
                ...$this->dadosFiscais($empresa, $atividade, $estimativa, $dados),
                'substituicao' => $substituicao === null ? null : ['chave' => $substituicao['chave'], 'codigo' => $substituicao['codigo'], 'motivo' => $substituicao['motivo']],
            ],
            'substitui_nota_id' => $substituicao['nota_id'] ?? null,
            'agendamento_id' => $dados->agendamentoId,
            'tomador_snapshot' => $dados->tomador === null ? null : ['tipo' => $tomador->tipo->value, ...$dados->tomador],
            'emitida_por' => $autor->id,
        ]);

        $this->notas->registrarEvento($nota, TipoEventoNotaEnum::CRIADA, null, StatusNotaEnum::PROCESSANDO, userId: $autor->id);
        EmitirNotaJob::dispatch($nota->id)->afterCommit();

        return $nota;
    }

    /**
     * Cópia de tudo que vai para a DPS e para a estimativa (RN9).
     *
     * @return array<string, mixed>
     */
    private function dadosFiscais(Empresa $empresa, Atividade $atividade, EstimativaImposto $estimativa, EmitirNotaData $dados): array
    {
        $contexto = new ContextoEmissao($empresa->id, $empresa->cnpj, (string) $empresa->municipio_ibge, $empresa->ambiente_emissao);

        return [
            'cnpj_prestador' => $empresa->cnpj,
            'nome_prestador' => $empresa->razao_social,
            'emails_copia' => $empresa->emails_padrao ?? [],
            // E0116/E0120: a IM vai só se o CNC do município tiver o cadastro (aprendido na emissão).
            'inscricao_municipal' => ($contexto->buscar()?->informar_im ?? true) ? $empresa->inscricao_municipal : null,
            'inscricao_municipal_cadastrada' => $empresa->inscricao_municipal,
            'municipio_emissor' => $empresa->municipio_ibge,
            'municipio_prestacao' => $dados->municipioPrestacaoIbge ?? $dados->obra['endereco']['municipio_ibge'] ?? $empresa->municipio_ibge,
            'codigo_tributacao_nacional' => $atividade->codigo_tributacao_nacional,
            'item_lista_servico' => $atividade->item_lista_servico,
            'codigo_nbs' => $atividade->nbs,
            'atividade_descricao' => $atividade->descricao,
            'anexo' => $estimativa->anexo,
            'faixa' => $estimativa->faixa,
            'rbt12' => $estimativa->receitaBruta12Meses,
            'aliquota_nominal' => $estimativa->aliquotaNominal,
            'percentual_tributos_dps' => $estimativa->percentualParaDps(),
            'partilha' => $estimativa->partilha,
            'cpp_fora_do_das' => $estimativa->cppForaDoDas,
            'obra' => $dados->obra,
        ];
    }

    private function exigirConfiguracao(Empresa $empresa): void
    {
        if ($empresa->regime !== RegimeTributarioEnum::SIMPLES_ME_EPP) {
            throw new DadosNotaInvalidosException('A emissão é compatível com empresas do Simples Nacional ME/EPP.');
        }
        $pendencias = array_column($this->empresaService->pendencias($empresa), 'mensagem');
        if (!$empresa->ativa) {
            $pendencias[] = 'A empresa está desativada.';
        }

        $contexto = new ContextoEmissao($empresa->id, $empresa->cnpj, (string) $empresa->municipio_ibge, $empresa->ambiente_emissao);
        if ($contexto->convenioVigente() === false) {
            $pendencias[] = 'O município da empresa ainda não emite pelo Emissor Nacional.';
        }

        if ($pendencias !== []) {
            throw new EmpresaNaoPodeEmitirException($pendencias);
        }
    }

    private function atividade(Empresa $empresa, ?int $id): Atividade
    {
        $consulta = $empresa->atividades();
        $atividade = $id !== null ? $consulta->whereKey($id)->first() : $consulta->orderByDesc('padrao')->orderBy('id')->first();

        return $atividade ?? throw new DadosNotaInvalidosException('Atividade não encontrada nesta empresa.');
    }

    /** Regras que a Sefin recusaria: melhor dizer antes, em português, do que gastar um número. */
    private function validarRegrasDaSefin(Atividade $atividade, EmitirNotaData $dados): void
    {
        if ($dados->issRetido && ($dados->tomador === null || $dados->tomador['endereco'] === null)) {
            throw new DadosNotaInvalidosException('ISS retido exige o tomador identificado e com endereço (regras E0204 e E0237 da Sefin).');
        }

        $municipioObra = $dados->obra['endereco']['municipio_ibge'] ?? null;
        if ($municipioObra !== null && $dados->municipioPrestacaoIbge !== null && $municipioObra !== $dados->municipioPrestacaoIbge) {
            throw new DadosNotaInvalidosException('O município da prestação deve coincidir com o endereço informado para a obra.');
        }

        if ($dados->obra === null && in_array($atividade->codigo_tributacao_nacional, (array) config('nfse.servicos_com_obra'), true)) {
            throw new DadosNotaInvalidosException('Serviço de construção: informe o CNO ou o endereço da obra (regra E0370 da Sefin).');
        }
    }
}
