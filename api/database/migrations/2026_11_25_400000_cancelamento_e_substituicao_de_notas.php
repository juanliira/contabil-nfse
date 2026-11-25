<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Cancelamento (RN6) e substituição (RN7) de notas, mais a permissão notas.cancelar. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notas_fiscais', function (Blueprint $table) {
            $table->timestamp('cancelada_em')->nullable();
            $table->unsignedBigInteger('cancelada_por')->nullable();
            $table->string('motivo_cancelamento_codigo', 2)->nullable();
            $table->string('motivo_cancelamento', 255)->nullable();
            $table->string('evento_cancelamento_caminho', 255)->nullable();
            // A nota nova aponta para a que ela substitui.
            $table->unsignedBigInteger('substitui_nota_id')->nullable();

            $table->foreign('cancelada_por')->references('id')->on('users')->nullOnDelete();
            $table->index('substitui_nota_id');
        });
        DB::statement('ALTER TABLE notas_fiscais ADD CONSTRAINT notas_substitui_fk FOREIGN KEY (conta_id, substitui_nota_id) REFERENCES notas_fiscais (conta_id, id) ON DELETE SET NULL (substitui_nota_id)');

        Artisan::call('permissoes:sincronizar');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE notas_fiscais DROP CONSTRAINT IF EXISTS notas_substitui_fk');
        Schema::table('notas_fiscais', function (Blueprint $table) {
            $table->dropForeign(['cancelada_por']);
            $table->dropColumn(['cancelada_em', 'cancelada_por', 'motivo_cancelamento_codigo', 'motivo_cancelamento', 'evento_cancelamento_caminho', 'substitui_nota_id']);
        });
    }
};
