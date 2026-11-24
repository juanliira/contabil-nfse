<?php

declare(strict_types=1);

namespace Tests\Unit\Nfse;

use App\Integrations\Nfse\SefinNacional\ManipuladorCurlMtls;
use App\Services\Certificado\CredencialCertificado;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaDps;
use Tests\TestCase;

/** Sem rede: porta fechada no próprio contêiner, só para exercitar o cURL de verdade. */
class ManipuladorCurlMtlsTest extends TestCase
{
    use CriaDps;

    private static ?CredencialCertificado $credencial = null;

    protected function setUp(): void
    {
        parent::setUp();
        self::$credencial ??= $this->credencialDeTeste();
    }

    #[Test]
    public function post_com_corpo_sem_resposta_vira_erro_de_conexao(): void
    {
        $this->expectException(ConnectionException::class);

        Http::setHandler(new ManipuladorCurlMtls(self::$credencial))
            ->timeout(2)->connectTimeout(1)
            ->post('https://127.0.0.1:1/nfse', ['dpsXmlGZipB64' => 'abc']);
    }

    #[Test]
    public function get_sem_resposta_vira_erro_de_conexao(): void
    {
        $this->expectException(ConnectionException::class);

        Http::setHandler(new ManipuladorCurlMtls(self::$credencial))->timeout(2)->connectTimeout(1)->get('https://127.0.0.1:1/dps/x');
    }

    #[Test]
    public function so_https(): void
    {
        $this->expectException(ConnectionException::class);

        Http::setHandler(new ManipuladorCurlMtls(self::$credencial))->timeout(2)->get('http://127.0.0.1:1/');
    }
}
