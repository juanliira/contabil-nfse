<?php

declare(strict_types=1);

namespace Tests\Feature\Rotas;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Toda rota da conta nasce com `permissao:`. Uma rota sem permissão só passa
 * se estiver na lista abaixo, o que torna a exceção uma decisão explícita.
 */
class InventarioRotasTest extends TestCase
{
    /** @var list<string> "MÉTODO uri" */
    private const array ROTAS_DA_CONTA_SEM_PERMISSAO = [
        // Dados básicos do escritório (nome, logo): qualquer usuário ativo dele pode ver.
        'GET api/conta/{contaExternalId}',
    ];

    #[Test]
    public function toda_rota_da_conta_exige_permissao_ou_e_excecao_explicita(): void
    {
        $semPermissao = collect(RouteFacade::getRoutes()->getRoutes())
            ->filter(fn (Route $r) => str_starts_with($r->uri(), 'api/conta/'))
            ->reject(fn (Route $r) => collect($r->gatherMiddleware())->contains(fn ($m) => is_string($m) && str_starts_with($m, 'permissao:')))
            ->map(fn (Route $r) => collect($r->methods())->reject(fn ($m) => $m === 'HEAD')->first().' '.$r->uri())
            ->values()
            ->all();

        $this->assertEqualsCanonicalizing(self::ROTAS_DA_CONTA_SEM_PERMISSAO, $semPermissao);
    }

    #[Test]
    public function toda_rota_da_conta_passa_pelo_verificador_de_conta(): void
    {
        $semVerificacao = collect(RouteFacade::getRoutes()->getRoutes())
            ->filter(fn (Route $r) => str_starts_with($r->uri(), 'api/conta/'))
            ->reject(fn (Route $r) => in_array('verificar.conta', $r->gatherMiddleware(), true))
            ->map(fn (Route $r) => $r->uri())
            ->all();

        $this->assertSame([], $semVerificacao);
    }

    #[Test]
    public function toda_rota_da_conta_exige_duas_etapas_de_quem_e_do_escritorio(): void
    {
        $semExigencia = collect(RouteFacade::getRoutes()->getRoutes())
            ->filter(fn (Route $r) => str_starts_with($r->uri(), 'api/conta/'))
            ->reject(fn (Route $r) => in_array('duas.etapas', $r->gatherMiddleware(), true))
            ->map(fn (Route $r) => $r->uri())
            ->all();

        $this->assertSame([], $semExigencia);
    }
}
