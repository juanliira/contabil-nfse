<?php

declare(strict_types=1);

namespace App\Support\Auditoria;

use Illuminate\Support\Facades\Request;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Contracts\Resolver;

final class UrlSemParametros implements Resolver
{
    public static function resolve(?Auditable $auditable = null): string
    {
        return Request::url();
    }
}
