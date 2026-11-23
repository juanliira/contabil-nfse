<?php

declare(strict_types=1);

namespace App\Providers;

use App\Integrations\Cnpj\BrasilApiConsultaCnpj;
use App\Integrations\Cnpj\ConsultaCnpjFalsa;
use App\Integrations\Cnpj\ConsultaCnpjInterface;
use App\Repositories\Certificado\CertificadoRepository;
use App\Repositories\Certificado\Contracts\CertificadoRepositoryInterface;
use App\Repositories\Empresa\AtividadeRepository;
use App\Repositories\Empresa\Contracts\AtividadeRepositoryInterface;
use App\Repositories\Empresa\Contracts\EmpresaRepositoryInterface;
use App\Repositories\Empresa\Contracts\TextoDescricaoRepositoryInterface;
use App\Repositories\Empresa\EmpresaRepository;
use App\Repositories\Empresa\TextoDescricaoRepository;
use App\Services\Certificado\CertificadoService;
use App\Services\Certificado\Contracts\CertificadoServiceInterface;
use App\Services\Empresa\AtividadeService;
use App\Services\Empresa\Contracts\AtividadeServiceInterface;
use App\Services\Empresa\Contracts\EmpresaServiceInterface;
use App\Services\Empresa\Contracts\TextoDescricaoServiceInterface;
use App\Services\Empresa\EmpresaService;
use App\Services\Empresa\TextoDescricaoService;
use Illuminate\Support\ServiceProvider;

class EmpresaServiceProvider extends ServiceProvider
{
    public array $bindings = [
        EmpresaRepositoryInterface::class => EmpresaRepository::class,
        AtividadeRepositoryInterface::class => AtividadeRepository::class,
        TextoDescricaoRepositoryInterface::class => TextoDescricaoRepository::class,
        CertificadoRepositoryInterface::class => CertificadoRepository::class,
        EmpresaServiceInterface::class => EmpresaService::class,
        AtividadeServiceInterface::class => AtividadeService::class,
        TextoDescricaoServiceInterface::class => TextoDescricaoService::class,
        CertificadoServiceInterface::class => CertificadoService::class,
    ];

    public function register(): void
    {
        $this->app->bind(ConsultaCnpjInterface::class, fn () => match (config('services.consulta_cnpj.provedor')) {
            'falso' => new ConsultaCnpjFalsa,
            default => new BrasilApiConsultaCnpj,
        });
    }
}
