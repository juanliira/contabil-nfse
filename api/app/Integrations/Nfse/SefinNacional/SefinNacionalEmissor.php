<?php

declare(strict_types=1);

namespace App\Integrations\Nfse\SefinNacional;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Integrations\Nfse\ConsultaDps;
use App\Integrations\Nfse\EmissorNfseInterface;
use App\Integrations\Nfse\ErroSefin;
use App\Integrations\Nfse\ResultadoEmissao;
use App\Integrations\Nfse\ResultadoEvento;
use App\Integrations\Nfse\SituacaoConsultaDpsEnum;
use App\Integrations\Nfse\SituacaoEmissaoEnum;
use App\Services\Certificado\CredencialCertificado;
use App\Services\Nfse\ChaveAcessoNfse;
use App\Services\Nfse\Evento\MontadorPedidoEvento;
use App\Services\Nfse\LeitorXmlNfse;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * API da Sefin Nacional (manual das APIs v1.2). Toda chamada é mTLS com o A1 da
 * empresa, passado em memória ao cURL por ManipuladorCurlMtls: o certificado
 * nunca vai para arquivo temporário. Sem novas tentativas automáticas no envio:
 * repetir sem consultar antes pode duplicar a nota (RN4).
 *
 * Campos JSON: `erro` {codigo, descricao} e `tipoAmbiente` conferidos na produção
 * restrita (24/11/2026); dpsXmlGZipB64, chaveAcesso, nfseXmlGZipB64 e `erros` vêm
 * das integrações públicas conhecidas. A leitura ignora maiúsculas.
 */
final readonly class SefinNacionalEmissor implements EmissorNfseInterface
{
    private const string CODIGO_DUPLICADA = 'E0014';

    private const string CODIGO_DPS_SEM_NFSE = 'E2404';

    public function emitir(string $dpsAssinada, string $idDps, AmbienteEmissaoEnum $ambiente, CredencialCertificado $credencial): ResultadoEmissao
    {
        try {
            $resposta = $this->cliente($ambiente, $credencial)->post('/nfse', [
                'dpsXmlGZipB64' => base64_encode((string) gzencode($dpsAssinada)),
            ]);
        } catch (ConnectionException) {
            return $this->registrar(ResultadoEmissao::incerta($idDps, 'A Sefin não respondeu a tempo (conexão ou tempo esgotado).'), null);
        }

        return $this->registrar($this->traduzirEmissao($resposta, $idDps), $resposta->status());
    }

    public function consultarDps(string $idDps, AmbienteEmissaoEnum $ambiente, CredencialCertificado $credencial): ConsultaDps
    {
        try {
            // A rota pede os 42 dígitos do Id, sem o prefixo "DPS": com ele, a produção restrita
            // responde E2400 (desde o fim de 11/2026) e a nota ficaria incerta para sempre.
            $resposta = $this->cliente($ambiente, $credencial)->get('/dps/'.rawurlencode(preg_replace('/^DPS/', '', $idDps)));
        } catch (ConnectionException) {
            return new ConsultaDps(SituacaoConsultaDpsEnum::SEM_RESPOSTA);
        }

        if ($resposta->successful()) {
            $dados = $resposta->json();
            $chave = is_array($dados) ? $this->texto($dados, 'chaveAcesso') : null;
            $chave = ChaveAcessoNfse::valida($chave) ? $chave : null;

            return new ConsultaDps(SituacaoConsultaDpsEnum::GEROU_NFSE, $chave);
        }

        // Qualquer outra coisa que não seja "não existe" mantém a dúvida: melhor ficar incerta do que duplicar.
        $dados = $resposta->json();
        if ($resposta->notFound() && is_array($dados)) {
            $erros = [...$this->listaDeErros($dados, 'erros'), ...$this->listaDeErros($dados, 'erro')];
            foreach ($erros as $erro) {
                if ($erro->codigo === self::CODIGO_DPS_SEM_NFSE
                    || preg_match('/^DPS não (?:encontrada|localizada)\.?$/iu', trim($erro->descricao))) {
                    return new ConsultaDps(SituacaoConsultaDpsEnum::NAO_ENCONTRADA);
                }
            }
        }

        return new ConsultaDps(SituacaoConsultaDpsEnum::SEM_RESPOSTA);
    }

    public function consultarNfse(string $chaveAcesso, AmbienteEmissaoEnum $ambiente, CredencialCertificado $credencial): ResultadoEmissao
    {
        try {
            $resposta = $this->cliente($ambiente, $credencial)->get('/nfse/'.rawurlencode($chaveAcesso));
        } catch (ConnectionException) {
            return ResultadoEmissao::incerta('', 'A Sefin não respondeu a consulta da nota.');
        }

        $dados = $resposta->json();
        $dados = is_array($dados) ? $dados : [];
        $xml = $this->descompactar($this->texto($dados, 'nfseXmlGZipB64'));

        if (!$resposta->successful() || $xml === null) {
            return ResultadoEmissao::incerta('', "Consulta da nota sem o XML (HTTP {$resposta->status()}).");
        }

        return new ResultadoEmissao(SituacaoEmissaoEnum::AUTORIZADA, (string) $this->texto($dados, 'idDps'), $chaveAcesso, $xml);
    }

    public function registrarEvento(string $chaveAcesso, string $pedidoAssinado, AmbienteEmissaoEnum $ambiente, CredencialCertificado $credencial): ResultadoEvento
    {
        try {
            $resposta = $this->cliente($ambiente, $credencial)->post('/nfse/'.rawurlencode($chaveAcesso).'/eventos', [
                'pedidoRegistroEventoXmlGZipB64' => base64_encode((string) gzencode($pedidoAssinado)),
            ]);
        } catch (ConnectionException) {
            return new ResultadoEvento(ResultadoEvento::INCERTO);
        }

        Log::info('[SefinNacional] pedido de evento', ['http' => $resposta->status()]);

        if ($resposta->serverError() || in_array($resposta->status(), [408, 409, 429], true)) {
            return new ResultadoEvento(ResultadoEvento::INCERTO);
        }

        $dados = $resposta->json();
        $dados = is_array($dados) ? $dados : [];
        if ($resposta->successful()) {
            $xml = $this->descompactar($this->texto($dados, 'eventoXmlGZipB64'));

            return $xml !== null && (new LeitorXmlNfse)->eventoCancelamento($xml, $chaveAcesso) !== null
                ? new ResultadoEvento(ResultadoEvento::REGISTRADO, $xml)
                : new ResultadoEvento(ResultadoEvento::INCERTO);
        }

        $erros = [...$this->listaDeErros($dados, 'erros'), ...$this->listaDeErros($dados, 'erro')];

        return new ResultadoEvento(ResultadoEvento::REJEITADO, erros: $erros !== [] ? $erros : [new ErroSefin("HTTP{$resposta->status()}", $this->motivoHttp($resposta->status()))]);
    }

    public function consultarEvento(string $chaveAcesso, string $tipoEvento, AmbienteEmissaoEnum $ambiente, CredencialCertificado $credencial): ResultadoEvento
    {
        try {
            // Os eventos de cancelamento e substituição têm um único registro. A consulta exige o sequencial.
            $resposta = $this->cliente($ambiente, $credencial)->get('/nfse/'.rawurlencode($chaveAcesso).'/eventos/'.rawurlencode($tipoEvento).'/1');
        } catch (ConnectionException) {
            return new ResultadoEvento(ResultadoEvento::INCERTO);
        }

        $dados = $resposta->json();
        if (!$resposta->successful() || !is_array($dados)) {
            return new ResultadoEvento(ResultadoEvento::INCERTO);
        }

        $eventos = array_is_list($dados) ? $dados : $this->valor($dados, 'eventos');
        if ($eventos === [] && $this->valor($dados, 'eventoXmlGZipB64') === null) {
            return new ResultadoEvento(ResultadoEvento::NAO_ENCONTRADO);
        }
        foreach ([$dados, ...(is_array($eventos) ? array_values($eventos) : [])] as $evento) {
            $compactado = is_array($evento) ? $this->texto($evento, 'eventoXmlGZipB64') : $evento;
            $xml = $this->descompactar(is_string($compactado) ? $compactado : null);
            if ($xml === null && is_array($evento) && ($arquivo = $this->texto($evento, 'arquivoXml')) !== null) {
                // arquivoXml traz em Base64 a string do XML já compactado e codificado.
                $conteudo = base64_decode($arquivo, true);
                $xml = $conteudo === false ? null : $this->descompactar($conteudo);
            }
            $leitor = new LeitorXmlNfse;
            $valido = match ($tipoEvento) {
                LeitorXmlNfse::EVENTO_SUBSTITUICAO => $leitor->chaveSubstitutaDoEvento($xml, $chaveAcesso) !== null,
                MontadorPedidoEvento::TIPO_CANCELAMENTO => $xml !== null && $leitor->eventoCancelamento($xml, $chaveAcesso) !== null,
                default => false,
            };
            if ($valido) {
                return new ResultadoEvento(ResultadoEvento::REGISTRADO, $xml);
            }
        }

        return new ResultadoEvento(ResultadoEvento::INCERTO);
    }

    public function consultarConvenio(string $municipioIbge, AmbienteEmissaoEnum $ambiente, CredencialCertificado $credencial): ?array
    {
        try {
            // Os parâmetros municipais ficam no ADN, não na Sefin (confirmado na produção restrita em 24/11/2026).
            $resposta = $this->cliente($ambiente, $credencial, 'url_parametros')->get('/'.rawurlencode($municipioIbge).'/convenio');
        } catch (ConnectionException) {
            return null;
        }

        $dados = $resposta->json();

        return $resposta->successful() && is_array($dados) ? $dados : null;
    }

    private function cliente(AmbienteEmissaoEnum $ambiente, CredencialCertificado $credencial, string $url = 'url'): PendingRequest
    {
        return Http::baseUrl((string) config("nfse.ambientes.{$ambiente->value}.{$url}"))
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('nfse.tempo_limite_segundos', 30))
            ->connectTimeout((int) config('nfse.tempo_conexao_segundos', 10))
            ->setHandler(new ManipuladorCurlMtls($credencial));
    }

    private function traduzirEmissao(Response $resposta, string $idDps): ResultadoEmissao
    {
        // 5xx, 408 e 429: pode ou não ter sido processada; só a consulta da DPS decide.
        if ($resposta->serverError() || in_array($resposta->status(), [408, 429], true)) {
            return ResultadoEmissao::incerta($idDps, "A Sefin respondeu HTTP {$resposta->status()}.");
        }

        $dados = $resposta->json();
        $dados = is_array($dados) ? $dados : [];

        if ($resposta->successful()) {
            return $this->autorizada($dados, $idDps);
        }

        // A Sefin responde `erro` (um objeto) nas consultas; o envio pode trazer `erros` (lista).
        $erros = [...$this->listaDeErros($dados, 'erros'), ...$this->listaDeErros($dados, 'erro')];
        if ($erros === []) {
            $erros = [new ErroSefin("HTTP{$resposta->status()}", $this->motivoHttp($resposta->status()))];
        }

        $duplicada = in_array(self::CODIGO_DUPLICADA, array_map(fn (ErroSefin $e) => $e->codigo, $erros), true);

        return new ResultadoEmissao(
            $duplicada ? SituacaoEmissaoEnum::DUPLICADA : SituacaoEmissaoEnum::REJEITADA,
            $idDps,
            erros: $erros,
        );
    }

    /** @param  array<mixed>  $dados */
    private function autorizada(array $dados, string $idDps): ResultadoEmissao
    {
        $xml = $this->descompactar($this->texto($dados, 'nfseXmlGZipB64'));
        $chave = $this->texto($dados, 'chaveAcesso') ?? ($xml !== null ? $this->chaveDoXml($xml) : null);

        // Sucesso sem chave não prova nada: tratar como dúvida e consultar.
        if (!ChaveAcessoNfse::valida($chave)) {
            return ResultadoEmissao::incerta($idDps, 'A Sefin respondeu sucesso sem a chave de acesso.');
        }

        return new ResultadoEmissao(
            SituacaoEmissaoEnum::AUTORIZADA,
            $idDps,
            $chave,
            $xml,
            alertas: $this->listaDeErros($dados, 'alertas'),
        );
    }

    private function motivoHttp(int $status): string
    {
        return match ($status) {
            401, 403 => 'A Sefin recusou a conexão. Confira se o certificado é ICP-Brasil, está válido e é da empresa.',
            404 => 'Endereço da Sefin não encontrado. Confira a URL do ambiente.',
            default => "A Sefin recusou o envio (HTTP {$status}) sem informar o motivo.",
        };
    }

    /** @param  array<mixed>  $dados @return list<ErroSefin> */
    private function listaDeErros(array $dados, string $campo): array
    {
        $lista = $this->valor($dados, $campo);
        if (!is_array($lista)) {
            return [];
        }
        // Às vezes vem um objeto só em vez de lista.
        if (!array_is_list($lista)) {
            $lista = [$lista];
        }

        $erros = [];
        foreach ($lista as $item) {
            if (is_array($item)) {
                $erros[] = new ErroSefin(
                    (string) ($this->texto($item, 'codigo') ?? 'SEM_CODIGO'),
                    (string) ($this->texto($item, 'descricao') ?? 'Sem descrição.'),
                    $this->texto($item, 'complemento'),
                );
            }
        }

        return $erros;
    }

    /** @param  array<mixed>  $dados */
    private function valor(array $dados, string $campo): mixed
    {
        foreach ($dados as $chave => $valor) {
            if (is_string($chave) && strcasecmp($chave, $campo) === 0) {
                return $valor;
            }
        }

        return null;
    }

    /** @param  array<mixed>  $dados */
    private function texto(array $dados, string $campo): ?string
    {
        $valor = $this->valor($dados, $campo);

        return is_scalar($valor) && (string) $valor !== '' ? (string) $valor : null;
    }

    private function descompactar(?string $base64): ?string
    {
        if ($base64 === null) {
            return null;
        }
        $binario = base64_decode($base64, true);
        $xml = $binario === false ? false : @gzdecode($binario, 2 * 1024 * 1024);

        return $xml === false ? null : $xml;
    }

    /** A chave é o Id do infNFSe sem o prefixo "NFS" (50 posições). */
    private function chaveDoXml(string $xml): ?string
    {
        return preg_match('/<infNFSe[^>]*\sId="NFS([0-9A-Z]{50})"/', $xml, $m) === 1 ? $m[1] : null;
    }

    /** Só situação, HTTP e códigos: nada da nota (tomador, valores, XML) vai para o log. */
    private function registrar(ResultadoEmissao $resultado, ?int $status): ResultadoEmissao
    {
        Log::info('[SefinNacional] envio de DPS', [
            'situacao' => $resultado->situacao->value,
            'http' => $status,
            'codigos' => $resultado->codigosDeErro(),
        ]);

        return $resultado;
    }
}
