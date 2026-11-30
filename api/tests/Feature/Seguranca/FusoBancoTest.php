<?php

declare(strict_types=1);

namespace Tests\Feature\Seguranca;

use App\Enums\Permissao\PapelEnum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaContas;
use Tests\TestCase;

class FusoBancoTest extends TestCase
{
    use CriaContas, RefreshDatabase;

    #[Test]
    public function migra_timestamp_legado_e_grava_novos_instantes_no_fuso_da_aplicacao(): void
    {
        $usuario = $this->criarUsuario(PapelEnum::DONO);
        $dados = DB::table('users')->where('id', $usuario->id);
        $dados->update(['aceitou_termos_em' => '2026-11-26T18:00:00+00:00']);

        $migracao = require database_path('migrations/2026_11_29_110000_corrigir_horarios_gravados_como_utc.php');
        $migracao->up();

        $utc = "(aceitou_termos_em at time zone 'UTC')::text as instante";
        $this->assertSame('2026-11-26 21:00:00', (clone $dados)->selectRaw($utc)->first()->instante);

        $usuario->forceFill(['aceitou_termos_em' => '2026-11-27 12:30:00'])->save();
        $this->assertSame('2026-11-27 15:30:00', (clone $dados)->selectRaw($utc)->first()->instante);
    }
}
