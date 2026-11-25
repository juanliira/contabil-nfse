<?php

declare(strict_types=1);

namespace App\Services\Nfse;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Exceptions\Certificado\CertificadoInvalidoException;
use App\Exceptions\Certificado\CertificadoNaoEncontradoException;
use App\Exceptions\Nfse\DpsInvalidaException;
use App\Integrations\Assinatura\AssinadorXmlInterface;
use App\Integrations\Nfse\EmissorNfseInterface;
use App\Integrations\Nfse\ResultadoEmissao;
use App\Integrations\Nfse\ResultadoEvento;
use App\Integrations\Nfse\SituacaoConsultaDpsEnum;
use App\Integrations\Nfse\SituacaoEmissaoEnum;
use App\Models\Empresa;
use App\Services\Certificado\Contracts\CertificadoServiceInterface;
use App\Services\Certificado\CredencialCertificado;
use App\Services\Nfse\Dps\DadosDps;
use App\Services\Nfse\Dps\MontadorDps;
use App\Services\Nfse\Dps\ValidadorXsd;
use App\Services\Nfse\Evento\MontadorPedidoEvento;
use Carbon\CarbonImmutable;

/**
 * Do dado da nota à resposta da Sefin, sem banco de notas ainda (Etapa 4):
 * montar, validar no XSD, assinar, validar de novo e enviar.
 */
final readonly class EmissaoDpsService
{
    public function __construct(
        private CertificadoServiceInterface $certificados,
        private AssinadorXmlInterface $assinador,
        private EmissorNfseInterface $emissor,
    ) {}

    /**
     * @throws DpsInvalidaException
     */
    public function assinar(Empresa $empresa, DadosDps $dados): DpsAssinada
    {
        $validador = ValidadorXsd::paraAmbiente($dados->ambiente);
        ['id' => $id, 'xml' => $xml] = MontadorDps::paraAmbiente($dados->ambiente)->montar($dados);
        $validador->validarDps($xml);

        $credencial = $this->certificados->credencialParaAssinar($empresa);
        $assinado = $this->assinador->assinar($xml, 'infDPS', $credencial);
        // De novo com a assinatura: o XSD também confere a estrutura do Signature.
        $validador->validarDps($assinado);

        return new DpsAssinada($id, $assinado, $dados->ambiente, $credencial);
    }

    /**
     * Envia. Se a Sefin disser que o número já gerou nota (E0014), consulta a DPS:
     * sendo nossa, a nota é recuperada como autorizada em vez de virar erro.
     * Incerta volta como está: quem chama consulta antes de reenviar (RN4).
     */
    public function enviar(DpsAssinada $dps): ResultadoEmissao
    {
        $resultado = $this->emissor->emitir($dps->xml, $dps->id, $dps->ambiente, $dps->credencial);

        return $resultado->situacao === SituacaoEmissaoEnum::DUPLICADA
            ? $this->reconciliar($dps) ?? $resultado
            : $resultado;
    }

    /**
     * Cancelamento (RN6, evento e101101): monta, valida no XSD, assina e envia.
     * Sem resposta, pergunta se o evento já está na nota antes de devolver "incerto".
     *
     * @throws DpsInvalidaException
     * @throws CertificadoNaoEncontradoException
     * @throws CertificadoInvalidoException
     */
    public function cancelar(Empresa $empresa, string $chave, AmbienteEmissaoEnum $ambiente, string $codigoMotivo, string $motivo): ResultadoEvento
    {
        $validador = ValidadorXsd::paraAmbiente($ambiente);
        $agora = CarbonImmutable::now((string) config('app.timezone'))->subSeconds((int) config('nfse.folga_dh_emissao_segundos', 60));
        ['xml' => $xml] = (new MontadorPedidoEvento)->cancelamento($ambiente, $chave, $empresa->cnpj, $codigoMotivo, $motivo, $agora);
        $validador->validarPedidoEvento($xml);

        $credencial = $this->certificados->credencialParaAssinar($empresa);
        $assinado = $this->assinador->assinar($xml, 'infPedReg', $credencial);
        $validador->validarPedidoEvento($assinado);

        $resultado = $this->emissor->registrarEvento($chave, $assinado, $ambiente, $credencial);
        if ($resultado->situacao !== ResultadoEvento::INCERTO) {
            return $resultado;
        }

        return $this->emissor->eventoRegistrado($chave, MontadorPedidoEvento::TIPO_CANCELAMENTO, $ambiente, $credencial) === true
            ? new ResultadoEvento(ResultadoEvento::REGISTRADO)
            : $resultado;
    }

    /**
     * D15: o município da empresa emite pelo Emissor Nacional? Pergunta ao ADN com o
     * certificado da empresa. Sem ele a Sefin recusa com E0039. null = sem resposta.
     */
    public function municipioEmiteNoNacional(Empresa $empresa): ?bool
    {
        $credencial = $this->certificados->credencialParaAssinar($empresa);
        $convenio = $this->emissor->consultarConvenio((string) $empresa->municipio_ibge, $empresa->ambiente_emissao, $credencial);
        $adere = data_get($convenio, 'parametrosConvenio.aderenteEmissorNacional');

        return $adere === null ? null : (int) $adere === 1;
    }

    /** RN4: o que a Sefin sabe desta DPS, para decidir uma nota incerta. */
    public function reconciliar(DpsAssinada $dps): ?ResultadoEmissao
    {
        return $this->recuperar($dps->id, $dps->ambiente, $dps->credencial)->resultado;
    }

    /**
     * RN4 sem a DPS em mãos (nota incerta guardada): consulta pelo Id.
     *
     * @throws CertificadoNaoEncontradoException
     * @throws CertificadoInvalidoException
     */
    public function consultarPorId(Empresa $empresa, string $idDps, AmbienteEmissaoEnum $ambiente): ConsultaNota
    {
        return $this->recuperar($idDps, $ambiente, $this->certificados->credencialParaAssinar($empresa));
    }

    private function recuperar(string $idDps, AmbienteEmissaoEnum $ambiente, CredencialCertificado $credencial): ConsultaNota
    {
        $consulta = $this->emissor->consultarDps($idDps, $ambiente, $credencial);

        if ($consulta->situacao !== SituacaoConsultaDpsEnum::GEROU_NFSE || $consulta->chaveAcesso === null) {
            return new ConsultaNota($consulta->situacao === SituacaoConsultaDpsEnum::GEROU_NFSE ? SituacaoConsultaDpsEnum::SEM_RESPOSTA : $consulta->situacao);
        }

        $nota = $this->emissor->consultarNfse($consulta->chaveAcesso, $ambiente, $credencial);

        // Sem o XML, ao menos a chave: a nota existe e não pode ser reenviada.
        return new ConsultaNota(SituacaoConsultaDpsEnum::GEROU_NFSE, new ResultadoEmissao(
            SituacaoEmissaoEnum::AUTORIZADA,
            $idDps,
            $consulta->chaveAcesso,
            $nota->autorizada() ? $nota->xmlNfse : null,
        ));
    }
}
