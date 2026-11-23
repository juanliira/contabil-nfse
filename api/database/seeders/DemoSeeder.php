<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Permissao\PapelEnum;
use App\Enums\Usuario\StatusUsuarioEnum;
use App\Models\Conta;
use App\Models\User;
use App\Services\Permissao\Contracts\PapelServiceInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Dados locais de demonstração (só `APP_ENV=local`), senha `password`.
 * Quem é do escritório entra sem duas etapas e configura no primeiro acesso,
 * como aconteceria de verdade.
 */
class DemoSeeder extends Seeder
{
    public function run(PapelServiceInterface $papelService): void
    {
        $escritorio = Conta::query()->create(['nome' => 'Contabilidade Demo', 'demo' => true]);
        $papelService->criarPapeisPadrao($escritorio);

        $this->usuario($papelService, $escritorio, PapelEnum::DONO, 'Dona Demo', 'dono@demo.local');
        $this->usuario($papelService, $escritorio, PapelEnum::EQUIPE, 'Analista Demo', 'equipe@demo.local');
        $this->usuario($papelService, $escritorio, PapelEnum::CLIENTE, 'Cliente Demo', 'cliente@demo.local');

        // Segundo escritório, para testar o isolamento à mão.
        $outro = Conta::query()->create(['nome' => 'Outro Escritório', 'demo' => true]);
        $papelService->criarPapeisPadrao($outro);
        $this->usuario($papelService, $outro, PapelEnum::DONO, 'Outro Dono', 'outro@demo.local');
    }

    private function usuario(PapelServiceInterface $papelService, Conta $conta, PapelEnum $papel, string $nome, string $email): void
    {
        $usuario = User::query()->create([
            'conta_id' => $conta->id,
            'tipo' => $papel->tipoUsuario(),
            'name' => $nome,
            'email' => $email,
            'password' => Hash::make('password'),
            'status' => StatusUsuarioEnum::ATIVO,
        ]);
        $usuario->forceFill(['email_verified_at' => now()])->save();
        $papelService->atribuir($usuario, $papel);
    }
}
