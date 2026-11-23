<?php

use App\Providers\AppServiceProvider;
use App\Providers\AuditoriaServiceProvider;
use App\Providers\AuthDominioServiceProvider;
use App\Providers\ContaServiceProvider;
use App\Providers\LegalServiceProvider;
use App\Providers\MidiaServiceProvider;
use App\Providers\UsuarioServiceProvider;

return [
    AppServiceProvider::class,
    AuditoriaServiceProvider::class,
    AuthDominioServiceProvider::class,
    ContaServiceProvider::class,
    LegalServiceProvider::class,
    MidiaServiceProvider::class,
    UsuarioServiceProvider::class,
];
