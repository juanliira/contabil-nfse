<?php

declare(strict_types=1);

namespace App\Services\Certificado;

use App\Exceptions\Certificado\CertificadoInvalidoException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Abre o .pfx/.p12 com a senha e extrai os metadados. Arquivos com cifras
 * antigas dependem do provedor "legacy" do OpenSSL (Dockerfile). A chave
 * privada é lida só para conferir que existe e é descartada na hora.
 */
final class LeitorCertificado
{
    /**
     * OID 2.16.76.1.3.3 (CNPJ da pessoa jurídica no ICP-Brasil) já em DER: o PHP não
     * decodifica o otherName do subjectAltName ("othername:<unsupported>"), então
     * o valor é procurado nos bytes do certificado, logo depois do OID.
     */
    private const string OID_CNPJ_DER = "\x06\x05\x60\x4C\x01\x03\x03";

    /**
     * @throws CertificadoInvalidoException
     */
    public function ler(#[\SensitiveParameter] string $conteudo, #[\SensitiveParameter] string $senha): DadosCertificado
    {
        $partes = [];

        if (!@openssl_pkcs12_read($conteudo, $partes, $senha)) {
            throw new CertificadoInvalidoException($this->motivoDaFalha());
        }

        if (empty($partes['pkey']) || empty($partes['cert'])) {
            throw new CertificadoInvalidoException('O arquivo não tem a chave privada. Exporte o certificado A1 com a chave.');
        }

        $info = openssl_x509_parse($partes['cert']);
        $der = $this->der((string) $partes['cert']);
        unset($partes);

        if ($info === false) {
            throw new CertificadoInvalidoException('O certificado está corrompido.');
        }

        $cn = (string) ($info['subject']['CN'] ?? '');

        return new DadosCertificado(
            cnpj: $this->cnpj($cn, $der),
            titular: mb_substr(trim((string) preg_replace('/:[0-9A-Z]{12}\d{2}$/', '', $cn)) ?: 'Sem nome', 0, 200),
            emissor: isset($info['issuer']['CN']) ? mb_substr((string) $info['issuer']['CN'], 0, 200) : null,
            numeroSerie: mb_substr((string) ($info['serialNumberHex'] ?? $info['serialNumber'] ?? ''), 0, 100),
            validoDe: Carbon::createFromTimestamp((int) $info['validFrom_time_t'], config('app.timezone')),
            validoAte: Carbon::createFromTimestamp((int) $info['validTo_time_t'], config('app.timezone')),
        );
    }

    /**
     * Abre o .pfx e devolve certificado e chave em PEM, só em memória.
     *
     * @throws CertificadoInvalidoException
     */
    public function abrirParaAssinar(#[\SensitiveParameter] string $conteudo, #[\SensitiveParameter] string $senha): CredencialCertificado
    {
        $dados = $this->ler($conteudo, $senha);
        $partes = [];
        openssl_pkcs12_read($conteudo, $partes, $senha);
        $chave = '';
        openssl_pkey_export($partes['pkey'], $chave);
        $certificado = (string) $partes['cert'];
        unset($partes);

        return new CredencialCertificado(
            certificadoPem: $certificado,
            chavePrivadaPem: $chave,
            cnpj: (string) $dados->cnpj,
            validoAte: $dados->validoAte->toImmutable(),
        );
    }

    /**
     * Traduz o erro do OpenSSL numa mensagem útil. Os códigos não carregam nada do
     * arquivo nem da senha; o motivo técnico vai para o log (nível info) para diagnóstico.
     */
    private function motivoDaFalha(): string
    {
        $erros = [];
        while (($erro = openssl_error_string()) !== false) {
            $erros[] = $erro;
        }
        $texto = implode(' | ', $erros);
        Log::info('[LeitorCertificado] .pfx recusado pelo OpenSSL', ['openssl' => $texto]);

        return match (true) {
            str_contains($texto, 'mac verify failure') => 'Senha do certificado incorreta. Confira maiúsculas, minúsculas e espaços no começo ou no fim.',
            str_contains($texto, 'unsupported') => 'O arquivo usa um tipo de criptografia que o sistema não conseguiu ler. Exporte o certificado de novo ou fale com o suporte.',
            str_contains($texto, 'asn1'), str_contains($texto, 'wrong tag'), str_contains($texto, 'header too long') => 'O arquivo não é um certificado A1 válido (.pfx ou .p12). Confira se não é o arquivo .cer ou um certificado A3.',
            default => 'Não foi possível abrir o certificado. Confira a senha e se o arquivo é um A1 (.pfx ou .p12).',
        };
    }

    /** e-CNPJ: "RAZAO SOCIAL:12345678000199" no CN; se não, o otherName do ICP-Brasil. */
    private function cnpj(string $cn, string $der): ?string
    {
        if (preg_match('/:([0-9A-Z]{12}\d{2})$/', $cn, $m) === 1) {
            return $m[1];
        }

        // Depois do OID vêm a tag [0], o tipo da string e os tamanhos (poucos bytes), e então os 14 dígitos.
        if (preg_match('/'.preg_quote(self::OID_CNPJ_DER, '/').'.{2,8}?([0-9A-Z]{12}\d{2})/s', $der, $m) === 1) {
            return $m[1];
        }

        return null;
    }

    /** PEM do certificado para os bytes DER. */
    private function der(string $pem): string
    {
        $base64 = preg_replace('/-----[^-]+-----|\s/', '', $pem) ?? '';

        return (string) base64_decode($base64, true);
    }
}
