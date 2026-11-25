<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * Etapa 4: notas.ver e notas.emitir. Os papéis já criados guardam as permissões
 * no banco (o enum é só a semente): o comando acrescenta as que faltam.
 */
return new class extends Migration
{
    public function up(): void
    {
        Artisan::call('permissoes:sincronizar');
    }

    public function down(): void
    {
        // Sem volta automática: tirar a emissão de um papel é decisão de produto.
    }
};
