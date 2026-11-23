<?php

declare(strict_types=1);

namespace Tests\Unit\Midia;

use App\Exceptions\Midia\ArquivoInvalidoException;
use App\Services\Midia\MidiaService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MidiaServiceTest extends TestCase
{
    #[Test]
    public function conteudo_que_nao_e_imagem_vira_erro_de_dominio_e_nada_e_salvo(): void
    {
        Storage::fake('s3');
        $falso = UploadedFile::fake()->createWithContent('foto.jpg', 'isto não é uma imagem');

        $this->expectException(ArquivoInvalidoException::class);

        try {
            (new MidiaService)->salvarImagem($falso, 'contas/1/teste', 600);
        } finally {
            $this->assertSame([], Storage::disk('s3')->allFiles());
        }
    }
}
