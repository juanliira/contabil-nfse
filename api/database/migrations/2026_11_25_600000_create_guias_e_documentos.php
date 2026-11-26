<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Guias de imposto e documentos da empresa (ESPECIFICACAO M6, M7 e §7.5).
 * FKs compostas (conta_id, empresa_id); situação da guia derivada, nunca gravada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guias', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conta_id');
            $table->unsignedBigInteger('empresa_id');
            $table->string('tipo', 20);
            $table->date('competencia');
            $table->date('vencimento');
            $table->decimal('valor', 12, 2);
            $table->string('codigo_barras', 48)->nullable();
            $table->string('arquivo_caminho', 255);
            $table->date('paga_em')->nullable();
            $table->unsignedBigInteger('paga_por')->nullable();
            $table->unsignedBigInteger('enviada_por')->nullable();
            $table->timestamps();

            $table->foreign(['conta_id', 'empresa_id'])->references(['conta_id', 'id'])->on('empresas')->cascadeOnDelete();
            $table->foreign('paga_por')->references('id')->on('users')->nullOnDelete();
            $table->foreign('enviada_por')->references('id')->on('users')->nullOnDelete();
            $table->index(['empresa_id', 'vencimento']);
            $table->index(['conta_id', 'paga_em', 'vencimento']);
        });
        DB::statement("ALTER TABLE guias ADD CONSTRAINT guias_tipo_check CHECK (tipo IN ('das','dctfweb','darf','fgts','iss','outra'))");
        DB::statement('ALTER TABLE guias ADD CONSTRAINT guias_valor_check CHECK (valor > 0)');
        DB::statement("ALTER TABLE guias ADD CONSTRAINT guias_codigo_check CHECK (codigo_barras IS NULL OR codigo_barras ~ '^([0-9]{44}|[0-9]{47}|[0-9]{48})$')");

        Schema::create('documentos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conta_id');
            $table->unsignedBigInteger('empresa_id');
            $table->string('categoria', 30);
            $table->string('nome', 150);
            $table->date('competencia')->nullable();
            $table->string('arquivo_caminho', 255);
            $table->string('tipo_arquivo', 50);
            $table->unsignedBigInteger('tamanho');
            $table->unsignedBigInteger('enviado_por')->nullable();
            $table->timestamps();

            $table->foreign(['conta_id', 'empresa_id'])->references(['conta_id', 'id'])->on('empresas')->cascadeOnDelete();
            $table->foreign('enviado_por')->references('id')->on('users')->nullOnDelete();
            $table->index(['empresa_id', 'categoria', 'competencia']);
        });
        DB::statement("ALTER TABLE documentos ADD CONSTRAINT documentos_categoria_check CHECK (categoria IN ('cartao_cnpj','contrato_social','alvara','termo_regime','contrato_escritorio','pro_labore','outros'))");
        // Pró-labore é por mês: sem competência não dá para achar o recibo depois.
        DB::statement("ALTER TABLE documentos ADD CONSTRAINT documentos_pro_labore_check CHECK (categoria <> 'pro_labore' OR competencia IS NOT NULL)");

        Artisan::call('permissoes:sincronizar');
    }

    public function down(): void
    {
        Schema::dropIfExists('documentos');
        Schema::dropIfExists('guias');
    }
};
