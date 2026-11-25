<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('permissions')->insertOrIgnore(['name' => 'certificado.baixar', 'guard_name' => 'web']);
        $baixar = DB::table('permissions')->where('name', 'certificado.baixar')->where('guard_name', 'web')->value('id');
        $revelar = DB::table('permissions')->where('name', 'certificado.revelar')->where('guard_name', 'web')->value('id');

        DB::table('role_has_permissions')->where('permission_id', $revelar)
            ->whereIn('role_id', DB::table('roles')->whereIn('name', ['equipe', 'cliente'])->select('id'))
            ->delete();

        foreach (DB::table('roles')->where('name', 'dono')->where('guard_name', 'web')->pluck('id') as $dono) {
            DB::table('role_has_permissions')->insertOrIgnore(['role_id' => $dono, 'permission_id' => $baixar]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('permissions')->where('name', 'certificado.baixar')->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
