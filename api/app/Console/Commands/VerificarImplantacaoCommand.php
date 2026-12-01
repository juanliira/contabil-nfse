<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Http\Middleware\LimitarProxiesConfiaveis;
use Illuminate\Console\Command;
use Illuminate\Support\ConfigurationUrlParser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Mailer\Transport\Smtp\SmtpTransport;
use Throwable;

final class VerificarImplantacaoCommand extends Command
{
    protected $signature = 'deploy:verificar {--smtp : Valida a conexão e a autenticação SMTP sem enviar mensagens}';

    protected $description = 'Bloqueia a partida com configuração insegura ou serviços essenciais indisponíveis';

    public function handle(ConfigurationUrlParser $urls): int
    {
        $erros = $this->configuracaoInsegura($urls);
        if ($erros === []) {
            $erros = $this->verificarServicos();
        }
        if ($erros === [] && $this->option('smtp')) {
            try {
                $transporte = Mail::mailer('smtp')->getSymfonyTransport();
                if (!$transporte instanceof SmtpTransport) {
                    throw new \LogicException;
                }
                $transporte->start();
                $transporte->stop();
            } catch (Throwable) {
                $erros[] = 'Falha ao verificar a conexão autenticada com o SMTP.';
            }
        }
        foreach ($erros as $erro) {
            $this->error($erro);
        }
        if ($erros !== []) {
            return self::FAILURE;
        }

        $this->info('Configuração de produção e serviços essenciais verificados.');

        return self::SUCCESS;
    }

    /** @return list<string> */
    private function configuracaoInsegura(ConfigurationUrlParser $urls): array
    {
        try {
            $db = $urls->parseConfiguration(config('database.connections.'.config('database.default'), []));
            $redis = $urls->parseConfiguration(config('database.redis.default', []));
            $redisCache = $urls->parseConfiguration(config('database.redis.cache', []));
        } catch (Throwable) {
            return ['Revise a configuração das conexões do PostgreSQL e do Redis.'];
        }
        $s3 = config('filesystems.disks.s3');
        $appKey = $this->decodificarChave(config('app.key'), chaveLaravel: true);
        $chaveA1 = $this->decodificarChave(config('certificado.chave_mestra'));

        $regras = [
            'APP_ENV deve ser production.' => app()->environment('production'),
            'Desligue APP_DEBUG.' => config('app.debug') === false,
            'Ative SEGURANCA_DUAS_ETAPAS.' => config('seguranca.duas_etapas_ativa') === true,
            'Configure TRUSTED_PROXIES com os IPs exatos dos proxies.' => LimitarProxiesConfiaveis::listaValida(config('seguranca.proxies_confiaveis'), somenteIps: true),
            'APP_URL e FRONTEND_URL devem ser URLs HTTPS.' => $this->https(config('app.url')) && $this->https(config('app.frontend_url')),
            'Proteja o cookie de sessão com Secure e HttpOnly.' => config('session.secure') === true && config('session.http_only') === true,
            'Configure chaves válidas e distintas para a aplicação e o A1.' => $appKey !== null && $chaveA1 !== null && $appKey !== $chaveA1,
            'Use uma credencial dedicada e sem valores padrão no PostgreSQL.' => ($db['driver'] ?? null) === 'pgsql'
                && $this->credencialValida($db['username'] ?? null) && $this->credencialValida($db['password'] ?? null),
            'Configure autenticação nas conexões Redis padrão e de cache.' => $this->credencialValida($redis['password'] ?? null)
                && $this->credencialValida($redisCache['password'] ?? null),
            'Configure o bucket privado e uma conta de serviço S3 sem credenciais padrão.' => config('filesystems.midia') === 's3'
                && filled($s3['bucket']) && $this->credencialValida($s3['key']) && $this->credencialValida($s3['secret']),
            'Use HTTPS no endpoint S3 personalizado.' => blank($s3['endpoint']) || $this->https($s3['endpoint'])
                || $this->servicoInternoDoDocker($s3['endpoint']),
            'Configure a credencial SMTP de produção com TLS.' => config('mail.default') === 'smtp'
                && config('mail.mailers.smtp.scheme') === 'smtps' && blank(config('mail.mailers.smtp.url'))
                && filled(config('mail.mailers.smtp.username')) && $this->credencialValida(config('mail.mailers.smtp.password')),
        ];

        return array_keys(array_filter($regras, fn (bool $ok) => !$ok));
    }

    /** @return list<string> */
    private function verificarServicos(): array
    {
        $erros = [];
        try {
            $role = DB::selectOne(<<<'SQL'
                SELECT EXISTS (
                    SELECT 1 FROM pg_roles
                    WHERE pg_has_role(oid, 'MEMBER')
                      AND (rolsuper OR rolcreatedb OR rolcreaterole OR rolreplication OR rolbypassrls
                        OR rolname IN ('pg_read_all_data', 'pg_write_all_data', 'pg_read_server_files',
                                       'pg_write_server_files', 'pg_execute_server_program'))
                ) OR has_database_privilege(current_database(), 'CREATE')
                  OR has_schema_privilege('public', 'CREATE')
                  OR EXISTS (
                    SELECT 1 FROM pg_class
                    WHERE relnamespace = 'public'::regnamespace AND relkind IN ('r', 'p', 'S')
                      AND pg_has_role(relowner, 'MEMBER')
                ) AS ampla
                SQL);
            if ($role->ampla) {
                $erros[] = 'Use um papel PostgreSQL de execução sem DDL, propriedade de tabelas ou privilégios administrativos.';
            }
        } catch (Throwable) {
            $erros[] = 'Falha ao verificar a conexão e o papel do PostgreSQL.';
        }
        try {
            foreach (['default', 'cache'] as $conexao) {
                $resposta = Redis::connection($conexao)->ping();
                if ($resposta !== true && ltrim((string) $resposta, '+') !== 'PONG') {
                    $erros[] = "O Redis não confirmou a conexão {$conexao}.";
                }
            }
        } catch (Throwable) {
            $erros[] = 'Falha ao verificar as conexões autenticadas do Redis.';
        }
        try {
            $versao = Storage::disk('s3')->getClient()->getBucketVersioning(['Bucket' => config('filesystems.disks.s3.bucket')]);
            if ($versao['Status'] !== 'Enabled') {
                $erros[] = 'Ative o versionamento no bucket privado.';
            }
        } catch (Throwable) {
            $erros[] = 'Falha ao verificar o versionamento do bucket privado.';
        }

        return $erros;
    }

    private function https(mixed $url): bool
    {
        return is_string($url) && filter_var($url, FILTER_VALIDATE_URL) !== false
            && parse_url($url, PHP_URL_SCHEME) === 'https';
    }

    /**
     * Exceção do piloto (DEPLOY.md): o MinIO roda na rede interna do compose, sem porta
     * publicada, e só a API fala com ele. Aceita http apenas para nome de serviço do
     * Docker (sem ponto e sem ser IP), nunca para endereço que saia da VPS.
     */
    private function servicoInternoDoDocker(mixed $url): bool
    {
        if (!is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false || parse_url($url, PHP_URL_SCHEME) !== 'http') {
            return false;
        }
        $host = (string) parse_url($url, PHP_URL_HOST);

        return preg_match('/^[a-z][a-z0-9-]*$/', $host) === 1 && $host !== 'localhost';
    }

    private function credencialValida(mixed $valor): bool
    {
        return is_string($valor) && trim($valor) !== ''
            && !in_array(strtolower(trim($valor)), [
                'root', 'postgres', 'minioadmin', 'admin', 'password', 'changeme',
                'secret', 'redis', 'default', 'null', 'pendente',
            ], true);
    }

    private function decodificarChave(mixed $chave, bool $chaveLaravel = false): ?string
    {
        if (!is_string($chave)) {
            return null;
        }
        $temPrefixo = str_starts_with($chave, 'base64:');
        $bytes = $chaveLaravel && !$temPrefixo ? $chave : base64_decode($temPrefixo ? substr($chave, 7) : $chave, true);

        return is_string($bytes) && strlen($bytes) === 32 ? $bytes : null;
    }
}
