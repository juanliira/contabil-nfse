<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agendamentos_nota', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conta_id')->constrained('contas')->cascadeOnDelete();
            $table->unsignedBigInteger('empresa_id');
            $table->foreignId('autor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('referencia', 100);
            $table->string('ambiente', 20);
            $table->string('cnpj', 14);
            $table->jsonb('pedido');
            $table->unsignedSmallInteger('dia_do_mes');
            $table->date('inicio');
            $table->date('fim')->nullable();
            $table->date('proxima_emissao')->nullable();
            $table->date('ultima_competencia')->nullable();
            $table->timestamp('pausado_em')->nullable();
            $table->text('falha')->nullable();
            $table->timestamps();
            $table->foreign(['conta_id', 'empresa_id'])->references(['conta_id', 'id'])->on('empresas')->cascadeOnDelete();
            $table->unique(['empresa_id', 'referencia']);
            $table->unique(['conta_id', 'empresa_id', 'id']);
        });

        DB::statement('ALTER TABLE agendamentos_nota ADD CONSTRAINT agendamentos_dia_check CHECK (dia_do_mes BETWEEN 1 AND 31)');
        DB::statement('CREATE INDEX agendamentos_vencidos_idx ON agendamentos_nota (proxima_emissao, id) WHERE pausado_em IS NULL AND proxima_emissao IS NOT NULL');

        Schema::table('notas_fiscais', function (Blueprint $table) {
            $table->unsignedBigInteger('agendamento_id')->nullable();
            $table->index(['agendamento_id', 'competencia']);
        });
        DB::statement('ALTER TABLE notas_fiscais ADD CONSTRAINT notas_agendamento_fk FOREIGN KEY (conta_id, empresa_id, agendamento_id) REFERENCES agendamentos_nota (conta_id, empresa_id, id) ON DELETE SET NULL (agendamento_id)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE notas_fiscais DROP CONSTRAINT notas_agendamento_fk');
        Schema::table('notas_fiscais', fn (Blueprint $table) => $table->dropColumn('agendamento_id'));
        Schema::dropIfExists('agendamentos_nota');
    }
};
