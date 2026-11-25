<?php

declare(strict_types=1);

namespace App\Services\Empresa;

use App\Data\Empresa\SalvarEmpresaData;
use App\Enums\Usuario\TipoUsuarioEnum;
use App\Exceptions\Empresa\CnpjEmpresaEmUsoException;
use App\Exceptions\Empresa\OperacaoEmpresaNaoPermitidaException;
use App\Integrations\Cnpj\ConsultaCnpjInterface;
use App\Integrations\Cnpj\DadosCnpj;
use App\Models\Conta;
use App\Models\Empresa;
use App\Models\User;
use App\Repositories\Certificado\Contracts\CertificadoRepositoryInterface;
use App\Repositories\Empresa\Contracts\EmpresaRepositoryInterface;
use App\Services\Empresa\Contracts\EmpresaServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

readonly class EmpresaService implements EmpresaServiceInterface
{
    public function __construct(
        private EmpresaRepositoryInterface $empresaRepository,
        private CertificadoRepositoryInterface $certificadoRepository,
        private ConsultaCnpjInterface $consultaCnpj,
    ) {}

    public function listar(User $usuario, array $filtros, int $pagina, int $porPagina): LengthAwarePaginator
    {
        return $this->empresaRepository->listarVisiveis($usuario, $filtros, $pagina, $porPagina);
    }

    public function buscar(User $usuario, int $id): Empresa
    {
        return $this->empresaRepository->buscarVisivel($usuario, $id);
    }

    public function consultarCnpj(string $cnpj): ?DadosCnpj
    {
        return $this->consultaCnpj->consultar($cnpj);
    }

    public function criar(Conta $conta, SalvarEmpresaData $dados): Empresa
    {
        if ($this->empresaRepository->cnpjEmUso($conta->id, $dados->cnpj)) {
            throw new CnpjEmpresaEmUsoException;
        }

        return $this->empresaRepository->criar([...$this->colunas($dados), 'conta_id' => $conta->id]);
    }

    public function atualizar(Empresa $empresa, SalvarEmpresaData $dados): Empresa
    {
        if ($this->empresaRepository->cnpjEmUso($empresa->conta_id, $dados->cnpj, $empresa->id)) {
            throw new CnpjEmpresaEmUsoException;
        }

        return $this->empresaRepository->atualizar($empresa, $this->colunas($dados));
    }

    public function definirAtiva(Empresa $empresa, bool $ativa): Empresa
    {
        return $this->empresaRepository->atualizar($empresa, ['ativa' => $ativa]);
    }

    public function definirClientes(Empresa $empresa, array $usuarioIds): Empresa
    {
        $usuarioIds = array_values(array_unique(array_map('intval', $usuarioIds)));

        $validos = User::query()->withoutGlobalScopes()
            ->where('conta_id', $empresa->conta_id)
            ->where('tipo', TipoUsuarioEnum::CLIENTE->value)
            ->whereIn('id', $usuarioIds)
            ->count();

        // Id de outra conta ou de alguém do escritório: recusa a lista inteira, sem dizer qual.
        if ($validos !== count($usuarioIds)) {
            throw new OperacaoEmpresaNaoPermitidaException('Só usuários clientes deste escritório podem ser vinculados à empresa.');
        }

        $this->empresaRepository->sincronizarClientes($empresa, $usuarioIds);

        return $empresa->refresh()->load('usuarios');
    }

    public function pendencias(Empresa $empresa): array
    {
        $pendencias = [];
        // Na listagem as relações já vêm carregadas: sem consulta extra por empresa.
        $certificado = $empresa->relationLoaded('certificadoAtivo') ? $empresa->certificadoAtivo : $this->certificadoRepository->ativoDa($empresa);

        if ($certificado === null) {
            $pendencias[] = ['codigo' => 'SEM_CERTIFICADO', 'mensagem' => 'Falta o certificado digital A1 (enviado pelo escritório).'];
        } elseif ($certificado->estaVencido()) {
            $pendencias[] = ['codigo' => 'CERTIFICADO_VENCIDO', 'mensagem' => 'O certificado digital venceu: o escritório precisa enviar o novo.'];
        }

        if ($empresa->inscricao_municipal === null) {
            $pendencias[] = ['codigo' => 'SEM_INSCRICAO_MUNICIPAL', 'mensagem' => 'Informe a inscrição municipal.'];
        }

        if ($empresa->municipio_ibge === null) {
            $pendencias[] = ['codigo' => 'SEM_MUNICIPIO', 'mensagem' => 'Informe o município (código IBGE).'];
        }

        if ($empresa->emissor_nacional === false) {
            $pendencias[] = ['codigo' => 'MUNICIPIO_FORA_EMISSOR_NACIONAL', 'mensagem' => 'O município da empresa ainda não emite pelo padrão nacional da NFS-e (Emissor Nacional).'];
        }

        if ($empresa->anexo_simples === null) {
            $pendencias[] = ['codigo' => 'SEM_ANEXO', 'mensagem' => 'Informe o anexo do Simples Nacional.'];
        }

        $temAtividade = $empresa->getAttribute('atividades_count') !== null
            ? $empresa->getAttribute('atividades_count') > 0
            : $empresa->atividades()->exists();

        if (!$temAtividade) {
            $pendencias[] = ['codigo' => 'SEM_ATIVIDADE', 'mensagem' => 'Cadastre ao menos uma atividade.'];
        }

        return $pendencias;
    }

    /** @return array<string, mixed> */
    private function colunas(SalvarEmpresaData $dados): array
    {
        return [
            'cnpj' => $dados->cnpj,
            'razao_social' => $dados->razaoSocial,
            'nome_fantasia' => $dados->nomeFantasia,
            'inscricao_municipal' => $dados->inscricaoMunicipal,
            'municipio_ibge' => $dados->municipioIbge,
            'municipio_nome' => $dados->municipioNome,
            'uf' => $dados->uf,
            'endereco' => $dados->endereco,
            'anexo_simples' => $dados->anexoSimples,
            'receita_inicial_12m' => $dados->receitaInicial12m,
            'serie_dps' => $dados->serieDps,
            'ambiente_emissao' => $dados->ambienteEmissao,
            'emails_padrao' => $dados->emailsPadrao,
        ];
    }
}
