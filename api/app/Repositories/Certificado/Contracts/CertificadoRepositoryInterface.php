<?php

declare(strict_types=1);

namespace App\Repositories\Certificado\Contracts;

use App\Models\Certificado;
use App\Models\Empresa;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

interface CertificadoRepositoryInterface
{
    public function ativoDa(Empresa $empresa): ?Certificado;

    /**
     * Desativa o atual (se houver) e grava o novo, na mesma transação, com a
     * empresa travada: dois envios ao mesmo tempo não deixam dois ativos.
     *
     * @param  array<string, mixed>  $dados
     */
    public function substituir(Empresa $empresa, array $dados): Certificado;

    /**
     * Ativos que chegaram a um marco de aviso ainda não avisado (sem escopo de conta: roda no agendador).
     *
     * @return Collection<int, Certificado>
     */
    public function paraAvisarVencimento(): Collection;

    public function marcarAviso(Certificado $certificado, int $dias): void;

    /** @return Collection<int, Certificado> */
    public function substituidosAntesDe(\DateTimeInterface $limite): Collection;

    public function apagar(Certificado $certificado): void;

    /** @return LazyCollection<int, Certificado> Todos, sem escopo (troca da chave mestra) */
    public function todos(): LazyCollection;

    public function trocarChaveCifrada(Certificado $certificado, string $chaveCifrada): void;
}
