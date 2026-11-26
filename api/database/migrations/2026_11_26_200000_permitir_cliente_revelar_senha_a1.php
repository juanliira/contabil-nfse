<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('permissions')->insertOrIgnore(['name' => 'certificado.revelar', 'guard_name' => 'web']);
        $permissao = DB::table('permissions')->where('name', 'certificado.revelar')->where('guard_name', 'web')->value('id');

        foreach (DB::table('roles')->where('name', 'cliente')->where('guard_name', 'web')->pluck('id') as $papel) {
            DB::table('role_has_permissions')->insertOrIgnore(['role_id' => $papel, 'permission_id' => $permissao]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $permissao = DB::table('permissions')->where('name', 'certificado.revelar')->where('guard_name', 'web')->value('id');

        DB::table('role_has_permissions')->where('permission_id', $permissao)
            ->whereIn('role_id', DB::table('roles')->where('name', 'cliente')->where('guard_name', 'web')->select('id'))
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
