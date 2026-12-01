<?php

declare(strict_types=1);

namespace Tests\Feature\Seguranca;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ImplantacaoSeguraTest extends TestCase
{
    #[Test]
    public function recusas_de_configuracao_ocorrem_antes_de_acessar_servicos(): void
    {
        config([
            'app.debug' => true,
            'seguranca.duas_etapas_ativa' => false,
            'seguranca.proxies_confiaveis' => ['0.0.0.0/0'],
            'database.default' => 'pgsql',
            'database.connections.pgsql.url' => 'postgresql://app:root@db/contabil',
            'database.redis.default.url' => 'redis://redis:6379',
            'database.redis.default.password' => null,
            'filesystems.disks.s3.key' => 'minioadmin',
        ]);
        DB::partialMock()->shouldReceive('selectOne')->never();
        Redis::shouldReceive('connection')->never();
        Storage::shouldReceive('disk')->never();

        $this->artisan('deploy:verificar')
            ->expectsOutput('APP_ENV deve ser production.')
            ->expectsOutput('Desligue APP_DEBUG.')
            ->expectsOutput('Ative SEGURANCA_DUAS_ETAPAS.')
            ->expectsOutput('Configure TRUSTED_PROXIES com IPs ou CIDRs restritos.')
            ->expectsOutput('Use uma credencial dedicada e sem valores padrão no PostgreSQL.')
            ->expectsOutput('Configure autenticação nas conexões Redis padrão e de cache.')
            ->expectsOutput('Configure o bucket privado e uma conta de serviço S3 sem credenciais padrão.')
            ->assertFailed();
    }

    #[Test]
    public function deploy_valida_papel_e_versionamento_antes_de_liberar_a_partida(): void
    {
        $this->app->instance('env', 'production');
        config([
            'app.debug' => false, 'app.url' => 'https://api.example.test', 'app.frontend_url' => 'https://app.example.test',
            'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
            'certificado.chave_mestra' => base64_encode(str_repeat('b', 32)),
            'seguranca.duas_etapas_ativa' => true, 'seguranca.proxies_confiaveis' => ['192.0.2.10'],
            'session.secure' => true, 'session.http_only' => true,
            'database.default' => 'pgsql',
            'database.connections.pgsql.url' => 'postgresql://contabil_app:senha-sintetica@db/contabil',
            'database.redis.default.password' => 'senha-redis-sintetica', 'database.redis.cache.password' => 'senha-redis-sintetica',
            'filesystems.midia' => 's3', 'filesystems.disks.s3.bucket' => 'contabil-exemplo',
            'filesystems.disks.s3.key' => 'contabil-servico', 'filesystems.disks.s3.secret' => 'senha-s3-sintetica',
        ]);
        DB::partialMock()->shouldReceive('selectOne')->twice()->andReturn((object) ['ampla' => true], (object) ['ampla' => false]);
        $redis = Mockery::mock();
        $redis->shouldReceive('ping')->times(4)->andReturn(true);
        Redis::shouldReceive('connection')->with('default')->twice()->andReturn($redis);
        Redis::shouldReceive('connection')->with('cache')->twice()->andReturn($redis);
        $s3 = Mockery::mock();
        $s3->shouldReceive('getBucketVersioning')->with(['Bucket' => 'contabil-exemplo'])->twice()
            ->andReturn(['Status' => 'Suspended'], ['Status' => 'Enabled']);
        $disco = Mockery::mock();
        $disco->shouldReceive('getClient')->twice()->andReturn($s3);
        Storage::shouldReceive('disk')->with('s3')->twice()->andReturn($disco);

        $this->artisan('deploy:verificar')
            ->expectsOutput('Use um papel PostgreSQL de execução sem DDL, propriedade de tabelas ou privilégios administrativos.')
            ->expectsOutput('Ative o versionamento no bucket privado.')
            ->assertFailed();
        $this->artisan('deploy:verificar')->assertSuccessful();
    }

    #[Test]
    public function somente_proxy_configurado_define_ip_e_https(): void
    {
        config(['seguranca.proxies_confiaveis' => ['192.0.2.0/28']]);
        Route::get('/teste-proxy', fn (Request $request) => [
            'ip' => $request->ip(), 'https' => $request->isSecure(), 'host' => $request->getHost(),
        ]);
        $headers = [
            'X-Forwarded-For' => '203.0.113.40', 'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'outro.example.test',
        ];

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.16'])
            ->getJson('http://origem.example.test/teste-proxy', $headers)
            ->assertExactJson(['ip' => '198.51.100.16', 'https' => false, 'host' => 'origem.example.test']);
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->getJson('http://origem.example.test/teste-proxy', $headers)
            ->assertExactJson(['ip' => '203.0.113.40', 'https' => true, 'host' => 'origem.example.test']);
    }

    #[Test]
    public function sessao_pode_ser_emitida_com_os_atributos_da_borda_https(): void
    {
        config(['session.secure' => true, 'session.http_only' => true, 'session.same_site' => 'lax']);
        $resposta = $this->get('https://origem.example.test/sanctum/csrf-cookie')->assertNoContent();
        $sessao = collect($resposta->headers->getCookies())->first(fn ($cookie) => $cookie->getName() === config('session.cookie'));

        self::assertNotNull($sessao);
        self::assertTrue($sessao->isSecure());
        self::assertTrue($sessao->isHttpOnly());
        self::assertSame('lax', $sessao->getSameSite());
    }
}
