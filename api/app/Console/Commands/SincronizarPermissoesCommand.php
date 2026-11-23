<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\Permissao\PapelEnum;
use App\Enums\Permissao\PermissoesEnum;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Rodar após o deploy quando o catálogo ganhar permissões novas. É só aditivo:
 * dá a cada papel fixo as permissões padrão que ele ainda não tem e nunca
 * remove o que o admin da conta configurou.
 */
class SincronizarPermissoesCommand extends Command
{
    protected $signature = 'permissoes:sincronizar';

    protected $description = 'Cria permissões novas do catálogo e acrescenta as padrão aos papéis existentes';

    public function handle(PermissionRegistrar $registrar): int
    {
        foreach (PermissoesEnum::valores() as $nome) {
            Permission::query()->firstOrCreate(['name' => $nome, 'guard_name' => 'web']);
        }
        $registrar->forgetCachedPermissions();

        $acrescentadas = 0;

        Role::query()->whereIn('name', PapelEnum::valores())->each(function (Role $role) use (&$acrescentadas): void {
            setPermissionsTeamId($role->team_id);
            $atuais = $role->permissions()->pluck('name')->all();
            $faltantes = array_values(array_diff(PermissoesEnum::paraPapel(PapelEnum::from($role->name)), $atuais));

            if ($faltantes !== []) {
                $role->givePermissionTo($faltantes);
                $acrescentadas += count($faltantes);
            }
        });

        $registrar->forgetCachedPermissions();
        $this->info("Permissões acrescentadas aos papéis: {$acrescentadas}.");

        return self::SUCCESS;
    }
}
