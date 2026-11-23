<?php

declare(strict_types=1);

namespace App\Support\Criptografia;

use Illuminate\Encryption\Encrypter;
use RuntimeException;

/**
 * Cifra em envelope (AES-256-GCM): cada segredo ganha uma chave de dados
 * aleatória, e só essa chave é cifrada com a chave mestra. Trocar a chave
 * mestra exige recifrar só as chaves de dados, não os arquivos.
 */
final readonly class CifraEnvelope
{
    private const string ALGORITMO = 'aes-256-gcm';

    public function __construct(#[\SensitiveParameter] private string $chaveMestra) {}

    /** Lê a chave do config; falha alto se não estiver definida (nunca cifrar com chave vazia). */
    public static function daConfig(string $chaveConfig = 'certificado.chave_mestra'): self
    {
        $bruta = (string) config($chaveConfig);
        $chave = base64_decode(str_starts_with($bruta, 'base64:') ? substr($bruta, 7) : $bruta, true);

        if ($chave === false || strlen($chave) !== 32) {
            throw new RuntimeException("Chave de cifra ausente ou inválida ({$chaveConfig}): defina 32 bytes em base64.");
        }

        return new self($chave);
    }

    /** @return array{chaveCifrada: string, valores: list<string>} */
    public function cifrar(#[\SensitiveParameter] string ...$valores): array
    {
        $chaveDados = random_bytes(32);
        $cifrador = new Encrypter($chaveDados, self::ALGORITMO);

        return [
            'chaveCifrada' => $this->mestre()->encryptString(base64_encode($chaveDados)),
            'valores' => array_map(fn (string $v): string => $cifrador->encryptString($v), array_values($valores)),
        ];
    }

    public function decifrar(#[\SensitiveParameter] string $chaveCifrada, #[\SensitiveParameter] string $valorCifrado): string
    {
        $chaveDados = base64_decode($this->mestre()->decryptString($chaveCifrada), true);

        return (new Encrypter((string) $chaveDados, self::ALGORITMO))->decryptString($valorCifrado);
    }

    /** Recifra a chave de dados com outra chave mestra (troca de chave). */
    public function recifrarChavePara(string $chaveCifrada, self $nova): string
    {
        return $nova->mestre()->encryptString($this->mestre()->decryptString($chaveCifrada));
    }

    private function mestre(): Encrypter
    {
        return new Encrypter($this->chaveMestra, self::ALGORITMO);
    }
}
