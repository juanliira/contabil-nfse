<?php

use App\Providers\AppServiceProvider;
use App\Providers\AuditoriaServiceProvider;
use App\Providers\AuthDominioServiceProvider;
use App\Providers\ContaServiceProvider;
use App\Providers\EmpresaServiceProvider;
use App\Providers\LegalServiceProvider;
use App\Providers\MidiaServiceProvider;
use App\Providers\NfseServiceProvider;
use App\Providers\NotaServiceProvider;
use App\Providers\UsuarioServiceProvider;

return [
    AppServiceProvider::class,
    AuditoriaServiceProvider::class,
    AuthDominioServiceProvider::class,
    ContaServiceProvider::class,
    EmpresaServiceProvider::class,
    LegalServiceProvider::class,
    MidiaServiceProvider::class,
    NfseServiceProvider::class,
    NotaServiceProvider::class,
    UsuarioServiceProvider::class,
];
