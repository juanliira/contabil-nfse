<?php

declare(strict_types=1);

namespace App\Services\Certificado;

use App\Exceptions\Certificado\CertificadoInvalidoException;
use Illuminate\Support\Carbon;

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
    public function ler(string $conteudo, string $senha): DadosCertificado
    {
        $partes = [];

        if (!@openssl_pkcs12_read($conteudo, $partes, $senha)) {
            // Esvazia a fila de erros do OpenSSL para não vazar em outra chamada.
            while (openssl_error_string() !== false) {
            }

            throw new CertificadoInvalidoException('Não foi possível abrir o certificado. Confira a senha e se o arquivo é um A1 (.pfx ou .p12).');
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
            titular: mb_substr(trim((string) preg_replace('/:\d{14}$/', '', $cn)) ?: 'Sem nome', 0, 200),
            emissor: isset($info['issuer']['CN']) ? mb_substr((string) $info['issuer']['CN'], 0, 200) : null,
            numeroSerie: mb_substr((string) ($info['serialNumberHex'] ?? $info['serialNumber'] ?? ''), 0, 100),
            validoDe: Carbon::createFromTimestamp((int) $info['validFrom_time_t']),
            validoAte: Carbon::createFromTimestamp((int) $info['validTo_time_t']),
        );
    }

    /** e-CNPJ: "RAZAO SOCIAL:12345678000199" no CN; se não, o otherName do ICP-Brasil. */
    private function cnpj(string $cn, string $der): ?string
    {
        if (preg_match('/:(\d{14})$/', $cn, $m) === 1) {
            return $m[1];
        }

        // Depois do OID vêm a tag [0], o tipo da string e os tamanhos (poucos bytes), e então os 14 dígitos.
        if (preg_match('/'.preg_quote(self::OID_CNPJ_DER, '/').'.{2,8}?(\d{14})/s', $der, $m) === 1) {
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
