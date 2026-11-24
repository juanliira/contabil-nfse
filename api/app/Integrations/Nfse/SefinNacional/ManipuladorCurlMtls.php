<?php

declare(strict_types=1);

namespace App\Integrations\Nfse\SefinNacional;

use App\Services\Certificado\CredencialCertificado;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;

/**
 * Manipulador do cliente HTTP (Guzzle) que faz a chamada com o cURL do PHP.
 * Existe porque o Guzzle 8 só aceita certificado de cliente por caminho de
 * arquivo e barra CURLOPT_SSLCERT_BLOB; aqui certificado e chave vão em
 * memória (ESPECIFICACAO §8). O Http::fake dos testes atua antes dele.
 */
final readonly class ManipuladorCurlMtls
{
    public function __construct(private CredencialCertificado $credencial) {}

    /** @param  array<string, mixed>  $opcoes */
    public function __invoke(RequestInterface $requisicao, array $opcoes): PromiseInterface
    {
        $curl = curl_init();
        curl_setopt_array($curl, $this->opcoesCurl($requisicao, $opcoes));

        $bruto = curl_exec($curl);
        $tamanhoCabecalho = (int) curl_getinfo($curl, CURLINFO_HEADER_SIZE);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $erro = curl_error($curl);

        if (!is_string($bruto) || $status === 0) {
            // Vira ConnectionException no Laravel: a emissão trata como "incerta".
            return Create::rejectionFor(new ConnectException("Sem resposta da Sefin: {$erro}", $requisicao));
        }

        return Create::promiseFor(new Response(
            $status,
            $this->cabecalhos(substr($bruto, 0, $tamanhoCabecalho)),
            substr($bruto, $tamanhoCabecalho),
        ));
    }

    /**
     * @param  array<string, mixed>  $opcoes
     * @return array<int, mixed>
     */
    private function opcoesCurl(RequestInterface $requisicao, array $opcoes): array
    {
        $cabecalhos = ['Expect:'];
        foreach ($requisicao->getHeaders() as $nome => $valores) {
            $cabecalhos[] = $nome.': '.implode(', ', $valores);
        }

        $corpo = (string) $requisicao->getBody();
        $metodo = $requisicao->getMethod();

        $curl = [
            CURLOPT_URL => (string) $requisicao->getUri(),
            CURLOPT_CUSTOMREQUEST => $metodo,
            CURLOPT_NOBODY => $metodo === 'HEAD',
            CURLOPT_HTTPHEADER => $cabecalhos,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_TIMEOUT => (int) ($opcoes['timeout'] ?? 30),
            CURLOPT_CONNECTTIMEOUT => (int) ($opcoes['connect_timeout'] ?? 10),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSLCERT_BLOB => $this->credencial->certificadoPem,
            CURLOPT_SSLCERTTYPE => 'PEM',
            CURLOPT_SSLKEY_BLOB => $this->credencial->chavePrivadaPem(),
            CURLOPT_SSLKEYTYPE => 'PEM',
        ];

        // Atribuição direta: o operador ... renumera chaves inteiras e trocaria a opção.
        if ($corpo !== '') {
            $curl[CURLOPT_POSTFIELDS] = $corpo;
        }

        return $curl;
    }

    /** Cabeçalhos da última resposta (pode haver um "100 Continue" antes). @return array<string, list<string>> */
    private function cabecalhos(string $bloco): array
    {
        $blocos = preg_split("/\r\n\r\n/", trim($bloco)) ?: [];
        $ultimo = (string) end($blocos);
        $cabecalhos = [];

        foreach (array_slice(explode("\r\n", $ultimo), 1) as $linha) {
            if (str_contains($linha, ':')) {
                [$nome, $valor] = explode(':', $linha, 2);
                $cabecalhos[trim($nome)][] = trim($valor);
            }
        }

        return $cabecalhos;
    }
}
