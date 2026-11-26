<?php

declare(strict_types=1);

namespace App\Providers;

use App\Repositories\Documento\Contracts\DocumentoRepositoryInterface;
use App\Repositories\Documento\DocumentoRepository;
use App\Repositories\Guia\Contracts\GuiaRepositoryInterface;
use App\Repositories\Guia\GuiaRepository;
use App\Repositories\Nota\Contracts\NotaFiscalRepositoryInterface;
use App\Repositories\Nota\Contracts\TomadorRepositoryInterface;
use App\Repositories\Nota\NotaFiscalRepository;
use App\Repositories\Nota\TomadorRepository;
use App\Services\Nota\Contracts\NotaFiscalServiceInterface;
use App\Services\Nota\NotaFiscalService;
use Illuminate\Support\ServiceProvider;

class NotaServiceProvider extends ServiceProvider
{
    public array $bindings = [
        NotaFiscalRepositoryInterface::class => NotaFiscalRepository::class,
        TomadorRepositoryInterface::class => TomadorRepository::class,
        NotaFiscalServiceInterface::class => NotaFiscalService::class,
        GuiaRepositoryInterface::class => GuiaRepository::class,
        DocumentoRepositoryInterface::class => DocumentoRepository::class,
    ];
}
