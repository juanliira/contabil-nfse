<?php

declare(strict_types=1);

namespace Tests\Concerns;

use Illuminate\Http\UploadedFile;
use Symfony\Component\Process\Process;

/**
 * Gera certificados A1 de teste na hora (autoassinados), no formato do ICP-Brasil:
 * CN "RAZAO SOCIAL:CNPJ". Nada de certificado real no repositório.
 */
trait CriaCertificados
{
    /**
     * @param  'moderno'|'legado'|'so_oid'  $formato  legado = cifras RC2/3DES de .pfx antigos;
     *                                                so_oid = CNPJ só no otherName 2.16.76.1.3.3
     */
    protected function gerarPfx(string $cnpj, string $senha = 'senha-do-pfx', int $diasValidade = 365, string $formato = 'moderno', int $diasInicio = 0): string
    {
        $pasta = sys_get_temp_dir().'/pfx-'.bin2hex(random_bytes(6));
        mkdir($pasta);
        $cn = $formato === 'so_oid' ? 'EMPRESA TESTE' : "EMPRESA TESTE:{$cnpj}";
        $extensao = $formato === 'so_oid' ? ['-addext', "subjectAltName=otherName:2.16.76.1.3.3;UTF8:{$cnpj}"] : [];

        // Validade no passado (vencido) precisa do `-not_before/-not_after` do openssl x509.
        $inicio = now()->addDays($diasInicio)->utc()->format('YmdHis').'Z';
        $fim = now()->addDays($diasInicio + $diasValidade)->utc()->format('YmdHis').'Z';

        $this->rodar(['openssl', 'req', '-newkey', 'rsa:2048', '-nodes', '-keyout', "{$pasta}/k.pem", '-out', "{$pasta}/r.csr", '-subj', "/CN={$cn}", ...$extensao]);
        $this->rodar(['openssl', 'x509', '-req', '-in', "{$pasta}/r.csr", '-key', "{$pasta}/k.pem", '-out', "{$pasta}/c.pem", '-not_before', $inicio, '-not_after', $fim, '-copy_extensions', 'copy']);
        $this->rodar([
            'openssl', 'pkcs12', '-export', ...($formato === 'legado' ? ['-legacy'] : []),
            '-inkey', "{$pasta}/k.pem", '-in', "{$pasta}/c.pem", '-out', "{$pasta}/a1.pfx", '-passout', 'env:SENHA_PFX',
        ], ['SENHA_PFX' => $senha]);

        $conteudo = (string) file_get_contents("{$pasta}/a1.pfx");
        array_map('unlink', glob("{$pasta}/*") ?: []);
        rmdir($pasta);

        return $conteudo;
    }

    protected function arquivoPfx(string $conteudo, string $nome = 'certificado.pfx'): UploadedFile
    {
        $caminho = tempnam(sys_get_temp_dir(), 'pfx');
        file_put_contents($caminho, $conteudo);

        return new UploadedFile($caminho, $nome, 'application/x-pkcs12', null, true);
    }

    /** @param  list<string>  $comando @param  array<string, string>  $ambiente */
    private function rodar(array $comando, array $ambiente = []): void
    {
        $processo = new Process($comando, null, $ambiente);
        $processo->mustRun();
    }
}
