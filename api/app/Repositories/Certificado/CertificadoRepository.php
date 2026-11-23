<?php

declare(strict_types=1);

namespace App\Repositories\Certificado;

use App\Models\Certificado;
use App\Models\Empresa;
use App\Repositories\Certificado\Contracts\CertificadoRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

class CertificadoRepository implements CertificadoRepositoryInterface
{
    public function ativoDa(Empresa $empresa): ?Certificado
    {
        return Certificado::query()->where('empresa_id', $empresa->id)->where('ativo', true)->first();
    }

    public function substituir(Empresa $empresa, array $dados): Certificado
    {
        return DB::transaction(function () use ($empresa, $dados): Certificado {
            Empresa::query()->withoutGlobalScopes()->whereKey($empresa->id)->lockForUpdate()->first();

            Certificado::query()->withoutGlobalScopes()
                ->where('empresa_id', $empresa->id)
                ->where('ativo', true)
                ->each(fn (Certificado $anterior) => $anterior->update(['ativo' => false, 'substituido_em' => now()]));

            return Certificado::query()->create([...$dados, 'conta_id' => $empresa->conta_id, 'empresa_id' => $empresa->id, 'ativo' => true]);
        });
    }

    public function paraAvisarVencimento(): Collection
    {
        $marcos = (array) config('certificado.avisos_dias', [30, 15, 7, 0]);
        $maior = max($marcos);

        return Certificado::query()->withoutGlobalScopes()
            ->with(['empresa' => fn ($q) => $q->withoutGlobalScopes()])
            ->where('ativo', true)
            ->where('valido_ate', '<=', now()->addDays($maior)->endOfDay())
            ->get();
    }

    public function marcarAviso(Certificado $certificado, int $dias): void
    {
        $certificado->forceFill(['ultimo_aviso_dias' => $dias])->saveQuietly();
    }

    public function substituidosAntesDe(\DateTimeInterface $limite): Collection
    {
        return Certificado::query()->withoutGlobalScopes()
            ->where('ativo', false)
            ->where('substituido_em', '<', $limite)
            ->get();
    }

    public function apagar(Certificado $certificado): void
    {
        $certificado->delete();
    }

    public function todos(): LazyCollection
    {
        return Certificado::query()->withoutGlobalScopes()->orderBy('id')->lazyById();
    }

    public function trocarChaveCifrada(Certificado $certificado, string $chaveCifrada): void
    {
        $certificado->forceFill(['chave_dados_cifrada' => $chaveCifrada])->saveQuietly();
    }
}
