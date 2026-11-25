<?php

declare(strict_types=1);

namespace App\Providers;

use App\Integrations\Cnpj\BrasilApiConsultaCnpj;
use App\Integrations\Cnpj\ConsultaCnpjEmCadeia;
use App\Integrations\Cnpj\ConsultaCnpjFalsa;
use App\Integrations\Cnpj\ConsultaCnpjInterface;
use App\Integrations\Cnpj\ReceitaWsConsultaCnpj;
use App\Integrations\Ibge\IbgeMunicipios;
use App\Integrations\Ibge\MunicipiosIbgeInterface;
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
use App\Services\Fiscal\CatalogoFiscal;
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
        $this->app->bind(MunicipiosIbgeInterface::class, IbgeMunicipios::class);
        // Catálogo fiscal oficial (Etapa 4B): lido uma vez por processo.
        $this->app->singleton(CatalogoFiscal::class);

        $this->app->bind(ConsultaCnpjInterface::class, function ($app): ConsultaCnpjInterface {
            $nomes = array_filter(array_map('trim', explode(',', (string) config('services.consulta_cnpj.provedor'))));

            if ($nomes === ['falso']) {
                return new ConsultaCnpjFalsa;
            }

            $fontes = array_values(array_map(fn (string $nome): ConsultaCnpjInterface => match ($nome) {
                'receitaws' => new ReceitaWsConsultaCnpj,
                default => new BrasilApiConsultaCnpj,
            }, $nomes));

            return new ConsultaCnpjEmCadeia($fontes, $app->make(MunicipiosIbgeInterface::class));
        });
    }
}
