<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * O log de auditoria é lido por conta (ESPECIFICACAO §4): a tabela padrão do
 * owen-it não tem tenant, então a conta é gravada junto de cada registro.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audits', function (Blueprint $table) {
            $table->foreignId('conta_id')->nullable()->after('id')->constrained('contas')->cascadeOnDelete();
            $table->index(['conta_id', 'created_at']);
            $table->index(['conta_id', 'auditable_type', 'auditable_id']);
        });
    }

    public function down(): void
    {
        Schema::table('audits', function (Blueprint $table) {
            $table->dropConstrainedForeignId('conta_id');
        });
    }
};
