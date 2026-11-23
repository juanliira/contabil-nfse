<?php

declare(strict_types=1);

namespace App\Http\Controllers\Midia;

use App\Http\Controllers\Controller;
use App\Services\Midia\MidiaService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Entrega arquivos de mídia por URL assinada (middleware `signed`). Sem login:
 * a assinatura com validade é a autorização, como um link de download.
 */
class MidiaController extends Controller
{
    public function mostrar(string $caminho): Response
    {
        $disco = Storage::disk(MidiaService::disco());

        abort_unless(!str_contains($caminho, '..') && $disco->exists($caminho), 404);

        return $disco->response($caminho, null, [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
