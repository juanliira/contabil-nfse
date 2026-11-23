<?php

declare(strict_types=1);

namespace App\Services\Midia;

use App\Exceptions\Midia\ArquivoInvalidoException;
use App\Services\Midia\Contracts\MidiaServiceInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Exceptions\ImageException;
use Intervention\Image\ImageManager;

readonly class MidiaService implements MidiaServiceInterface
{
    public function salvar(UploadedFile $arquivo, string $pasta): string
    {
        $extensao = strtolower($arquivo->extension() ?: 'bin');
        $caminho = trim($pasta, '/').'/'.Str::uuid().'.'.$extensao;

        Storage::disk(self::disco())->put($caminho, $arquivo->getContent(), ['ContentType' => $arquivo->getMimeType()]);

        return $caminho;
    }

    public function salvarImagem(UploadedFile $arquivo, string $pasta, int $ladoMaximo): string
    {
        try {
            $imagem = (new ImageManager(new Driver))->decodePath($arquivo->getRealPath());
        } catch (ImageException) {
            // Segunda barreira: o FormRequest já confere o tipo pelo conteúdo.
            throw new ArquivoInvalidoException;
        }

        $imagem->scaleDown(width: $ladoMaximo, height: $ladoMaximo);

        // PNG preserva transparência (logos); o resto vira JPEG, bem menor para fotos.
        $ehPng = $arquivo->getMimeType() === 'image/png';
        $conteudo = $ehPng ? $imagem->encodeUsingMediaType('image/png') : $imagem->encodeUsingMediaType('image/jpeg', quality: 82);
        $extensao = $ehPng ? 'png' : 'jpg';

        $caminho = trim($pasta, '/').'/'.Str::uuid().'.'.$extensao;
        Storage::disk(self::disco())->put($caminho, (string) $conteudo, ['ContentType' => $conteudo->mediaType()]);

        return $caminho;
    }

    public function copiar(?string $caminho, string $pasta): ?string
    {
        if ($caminho === null || $caminho === '' || !Storage::disk(self::disco())->exists($caminho)) {
            return null;
        }

        $novo = trim($pasta, '/').'/'.Str::uuid().'.'.pathinfo($caminho, PATHINFO_EXTENSION);
        Storage::disk(self::disco())->copy($caminho, $novo);

        return $novo;
    }

    public function remover(?string $caminho): void
    {
        if ($caminho !== null && $caminho !== '') {
            Storage::disk(self::disco())->delete($caminho);
        }
    }

    public function url(string $caminho): string
    {
        // Curta, mas estável dentro da hora: o navegador ainda consegue cachear.
        return URL::temporarySignedRoute('midia.mostrar', now()->startOfHour()->addHours(2), ['caminho' => $caminho]);
    }

    public static function disco(): string
    {
        return (string) config('filesystems.midia', 's3');
    }
}
