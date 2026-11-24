<?php

declare(strict_types=1);

namespace App\Services\Certificado\Contracts;

use App\Exceptions\Certificado\CertificadoInvalidoException;
use App\Exceptions\Certificado\CertificadoNaoEncontradoException;
use App\Exceptions\Certificado\LimiteRevelacaoCertificadoException;
use App\Models\Certificado;
use App\Models\Empresa;
use App\Models\User;
use App\Services\Certificado\CredencialCertificado;
use Illuminate\Http\UploadedFile;

/** Certificado A1 (ESPECIFICACAO §8 e RN12). */
interface CertificadoServiceInterface
{
    public function ativo(Empresa $empresa): ?Certificado;

    /**
     * Valida (senha, CNPJ da empresa, validade), cifra e troca o ativo.
     *
     * @throws CertificadoInvalidoException
     */
    public function enviar(User $autor, Empresa $empresa, UploadedFile $arquivo, #[\SensitiveParameter] string $senha): Certificado;

    /**
     * Devolve a senha em claro. Quem chama já exigiu reautenticação.
     *
     * @throws CertificadoNaoEncontradoException
     * @throws LimiteRevelacaoCertificadoException
     */
    public function revelarSenha(User $autor, Empresa $empresa): string;

    /**
     * Devolve o conteúdo do .pfx original. Quem chama já exigiu reautenticação.
     *
     * @return array{conteudo: string, nomeArquivo: string}
     *
     * @throws CertificadoNaoEncontradoException
     * @throws LimiteRevelacaoCertificadoException
     */
    public function baixar(User $autor, Empresa $empresa): array;

    /**
     * Abre o A1 ativo em memória para assinar uma emissão e registra o uso na auditoria.
     * Não consome o limite de revelações: a pessoa não vê senha nem arquivo.
     *
     * @throws CertificadoNaoEncontradoException
     * @throws CertificadoInvalidoException vencido ou não abre mais
     */
    public function credencialParaAssinar(Empresa $empresa): CredencialCertificado;

    /** Envia os avisos de 30, 15, 7 e 0 dias que ainda não saíram. Devolve quantos certificados avisou. */
    public function avisarVencimentos(): int;

    /** Apaga do bucket e do banco os substituídos há mais do prazo. Devolve quantos. */
    public function apagarSubstituidos(): int;

    /** Recifra as chaves de dados com a chave mestra atual (a anterior vem do config). Devolve quantos. */
    public function recifrarComChaveNova(): int;
}
