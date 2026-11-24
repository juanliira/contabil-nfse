<?php

declare(strict_types=1);

namespace App\Services\Certificado;

use Carbon\CarbonImmutable;
use LogicException;

/**
 * O A1 aberto, só em memória, pelo tempo de uma emissão (ESPECIFICACAO §8):
 * PEM do certificado (público) e da chave privada. Não serializa, não aparece
 * em var_dump/dd e nunca vai para fila, cache, log ou disco.
 */
final class CredencialCertificado
{
    public function __construct(
        public readonly string $certificadoPem,
        #[\SensitiveParameter] private readonly string $chavePrivadaPem,
        public readonly string $cnpj,
        public readonly CarbonImmutable $validoAte,
    ) {}

    public function chavePrivadaPem(): string
    {
        return $this->chavePrivadaPem;
    }

    /** Certificado em base64 sem cabeçalho, como vai no X509Certificate da assinatura. */
    public function certificadoBase64(): string
    {
        return (string) preg_replace('/-----[^-]+-----|\s/', '', $this->certificadoPem);
    }

    /** @return array<string, string> */
    public function __debugInfo(): array
    {
        return ['cnpj' => $this->cnpj, 'chavePrivadaPem' => '[oculta]'];
    }

    public function __serialize(): array
    {
        throw new LogicException('A credencial do certificado não pode ser serializada.');
    }
}
