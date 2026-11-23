<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Permissao\PermissoesEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissoesSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PermissoesEnum::valores() as $nome) {
            Permission::query()->firstOrCreate(['name' => $nome, 'guard_name' => 'web']);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
