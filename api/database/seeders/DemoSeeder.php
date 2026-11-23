<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Empresa\AnexoSimplesEnum;
use App\Enums\Permissao\PapelEnum;
use App\Enums\Usuario\StatusUsuarioEnum;
use App\Models\Conta;
use App\Models\Empresa;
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
        $cliente = $this->usuario($papelService, $escritorio, PapelEnum::CLIENTE, 'Cliente Demo', 'cliente@demo.local');

        // Empresa do cliente, quase pronta: falta só o certificado (envia-se pela tela).
        $empresa = Empresa::query()->create([
            'conta_id' => $escritorio->id,
            'cnpj' => '11222333000181',
            'razao_social' => 'DEMO DESENVOLVIMENTO DE SISTEMAS LTDA',
            'nome_fantasia' => 'Demo Sistemas',
            'inscricao_municipal' => '1234567',
            'municipio_ibge' => '3550308',
            'municipio_nome' => 'São Paulo',
            'uf' => 'SP',
            'anexo_simples' => AnexoSimplesEnum::III,
            'emails_padrao' => ['cliente@demo.local'],
        ]);
        $empresa->usuarios()->attach($cliente->id, ['conta_id' => $escritorio->id]);
        $empresa->atividades()->create([
            'conta_id' => $escritorio->id,
            'codigo_tributacao_nacional' => '010401',
            'item_lista_servico' => '01.04',
            'cnae' => '6201501',
            'descricao' => 'Elaboração de programas de computadores',
            'padrao' => true,
        ]);
        $empresa->textos()->create([
            'conta_id' => $escritorio->id,
            'titulo' => 'Desenvolvimento mensal',
            'texto' => 'Prestação de serviços de desenvolvimento de software referente a {mes}/{ano}.',
        ]);

        // Segundo escritório, para testar o isolamento à mão.
        $outro = Conta::query()->create(['nome' => 'Outro Escritório', 'demo' => true]);
        $papelService->criarPapeisPadrao($outro);
        $this->usuario($papelService, $outro, PapelEnum::DONO, 'Outro Dono', 'outro@demo.local');
    }

    private function usuario(PapelServiceInterface $papelService, Conta $conta, PapelEnum $papel, string $nome, string $email): User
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

        return $usuario;
    }
}
