<?php

declare(strict_types=1);

namespace Tests\Feature\Seguranca;

use App\Enums\Auth\TipoTokenJwtEnum;
use App\Enums\Permissao\PapelEnum;
use App\Enums\Usuario\StatusUsuarioEnum;
use App\Models\User;
use App\Services\Auth\Contracts\JwtServiceInterface;
use PDO;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\ComCommitsReais;
use Tests\Concerns\CriaContas;
use Tests\TestCase;

/**
 * Contenção de verdade: dois processos PHP, cada um com a sua conexão ao
 * PostgreSQL, usam o mesmo link (ou dois links do mesmo convite) ao mesmo tempo.
 * Uma terceira conexão segura a linha do usuário até os dois estarem esperando
 * por ela; ao soltar, os dois disputam e só um pode vencer.
 */
class CorridaTokensTest extends TestCase
{
    use ComCommitsReais, CriaContas;

    private const string SENHA_NOVA = 'Senha-Nova-Corrida-2026';

    #[Test]
    public function dois_pedidos_com_o_mesmo_link_de_redefinicao_so_um_troca_a_senha(): void
    {
        $usuario = $this->criarUsuario(PapelEnum::CLIENTE);
        $token = $this->emitir($usuario, ['tipo' => TipoTokenJwtEnum::REDEFINICAO_SENHA->value, 'versao_senha' => $usuario->fresh()->versao_senha]);

        $resultados = $this->disputar($usuario, [['redefinir', $token], ['redefinir', $token]]);

        $this->assertSame([0, 3], $resultados, 'Exatamente um vence e o outro é recusado pela regra.');
        $this->assertSame(1, $usuario->fresh()->versao_senha);
    }

    #[Test]
    public function dois_links_validos_do_mesmo_convite_so_um_ativa_o_usuario(): void
    {
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $convidado = User::factory()->for($dono->conta)->convidado()->comPapel(PapelEnum::CLIENTE)->create();
        // Convite reenviado: dois links diferentes, os dois ainda válidos.
        $claims = ['conta_id' => $convidado->conta_id, 'tipo' => TipoTokenJwtEnum::CONVITE->value];
        $primeiro = $this->emitir($convidado, $claims);
        $segundo = $this->emitir($convidado, $claims);

        $resultados = $this->disputar($convidado, [['convite', $primeiro], ['convite', $segundo]]);

        $this->assertSame([0, 3], $resultados);
        $convidado = $convidado->fresh();
        $this->assertSame(StatusUsuarioEnum::ATIVO, $convidado->status);
        $this->assertSame(1, $convidado->versao_senha, 'A senha foi gravada uma vez só.');
        // Aceite legal na mesma transação do vencedor.
        $this->assertNotNull($convidado->aceitou_termos_em);
    }

    /** @param  array<string, mixed>  $claims */
    private function emitir(User $usuario, array $claims): string
    {
        return app(JwtServiceInterface::class)->emitir(['sub' => $usuario->id, ...$claims], 1);
    }

    /**
     * @param  list<array{0: string, 1: string}>  $pedidos
     * @return list<int> códigos de saída dos filhos, em ordem
     */
    private function disputar(User $usuario, array $pedidos): array
    {
        $trava = $this->outraConexao();
        $trava->beginTransaction();
        $trava->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE')->execute([$usuario->id]);

        $filhos = array_map(fn (array $p) => $this->iniciarFilho($p[0], $p[1]), $pedidos);
        $this->esperarFilhosBloqueados($trava, $filhos);
        $trava->rollBack();

        $codigos = array_map(fn (array $f) => $this->terminarFilho($f), $filhos);
        sort($codigos);

        return $codigos;
    }

    /** @return array{processo: resource, saida: resource} */
    private function iniciarFilho(string $acao, string $token): array
    {
        $processo = proc_open(
            [PHP_BINARY, base_path('tests/Support/corrida.php'), $acao, $token, self::SENHA_NOVA],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            base_path(),
            $this->ambienteDeTeste(),
        );
        $this->assertIsResource($processo);

        return ['processo' => $processo, 'saida' => $pipes[1], 'erro' => $pipes[2]];
    }

    /**
     * O filho não herda o que o PHPUnit pôs em $_ENV: sem isto ele subiria com o
     * .env local, no banco de desenvolvimento. Vai o ambiente desta suíte inteiro.
     *
     * @return array<string, string>
     */
    private function ambienteDeTeste(): array
    {
        $ambiente = array_filter([...getenv(), ...$_ENV, ...$_SERVER], fn ($v, $k) => is_string($k) && is_scalar($v), ARRAY_FILTER_USE_BOTH);

        return array_map(fn ($v) => (string) $v, [...$ambiente, 'APP_ENV' => 'testing', 'DB_CONNECTION' => (string) config('database.default')]);
    }

    /** Os dois filhos precisam estar parados na trava; senão não há disputa. */
    /** @param  list<array{processo: resource, saida: resource, erro: resource}>  $filhos */
    private function esperarFilhosBloqueados(PDO $trava, array $filhos): void
    {
        $quantos = count($filhos);
        $limite = microtime(true) + 20;
        do {
            foreach ($filhos as $filho) {
                if (!proc_get_status($filho['processo'])['running']) {
                    $trava->rollBack();
                    $this->fail('Um filho terminou antes da disputa: '.stream_get_contents($filho['saida']).stream_get_contents($filho['erro']));
                }
            }
            // Dentro de uma transação o PostgreSQL congela a visão de pg_stat_activity: limpa antes de olhar.
            $trava->query('SELECT pg_stat_clear_snapshot()');
            $bloqueados = (int) $trava->query("SELECT count(*) FROM pg_stat_activity WHERE wait_event_type = 'Lock' AND datname = current_database()")->fetchColumn();
            if ($bloqueados >= $quantos) {
                return;
            }
            usleep(50_000);
        } while (microtime(true) < $limite);

        $trava->rollBack();
        $this->fail("Só {$bloqueados} de {$quantos} processos chegaram à trava.");
    }

    /** @param  array{processo: resource, saida: resource, erro: resource}  $filho */
    private function terminarFilho(array $filho): int
    {
        $saida = stream_get_contents($filho['saida']).stream_get_contents($filho['erro']);
        fclose($filho['saida']);
        fclose($filho['erro']);
        $codigo = proc_close($filho['processo']);
        $this->assertContains($codigo, [0, 3], "Filho terminou com erro inesperado: {$saida}");

        return $codigo;
    }
}
