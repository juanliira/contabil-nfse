<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * D12: enviar e trocar o certificado A1 passa a ser só do escritório. Os papéis
 * "cliente" já criados guardam as permissões no banco (o enum é só a semente),
 * então a permissão sai deles aqui.
 */
return new class extends Migration
{
    public function up(): void
    {
        $permissao = DB::table('permissions')->where('name', 'certificado.gerenciar')->value('id');

        if ($permissao !== null) {
            $papeisCliente = DB::table('roles')->where('name', 'cliente')->pluck('id');
            DB::table('role_has_permissions')->where('permission_id', $permissao)->whereIn('role_id', $papeisCliente)->delete();
            // Permissão dada direto a um usuário cliente (fora do papel) também sai.
            DB::table('model_has_permissions')->where('permission_id', $permissao)
                ->whereIn('model_id', DB::table('users')->where('tipo', 'cliente')->pluck('id'))
                ->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Sem volta automática: devolver o envio ao cliente é decisão de produto, não de deploy.
    }
};
