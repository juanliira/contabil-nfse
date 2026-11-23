<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Certificado A1 da empresa (ESPECIFICACAO §8). O arquivo cifrado fica no bucket
 * privado; aqui ficam a senha e a chave de dados, ambas cifradas (envelope com
 * CERTIFICADO_CHAVE_MESTRA, separada do APP_KEY), e só metadados em claro.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificados', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conta_id');
            $table->unsignedBigInteger('empresa_id');
            $table->string('arquivo_caminho');
            $table->text('senha_cifrada');
            $table->text('chave_dados_cifrada');
            $table->string('cnpj_titular', 14);
            $table->string('titular', 200);
            $table->string('emissor', 200)->nullable();
            $table->string('numero_serie', 100);
            $table->timestampTz('valido_de');
            $table->timestampTz('valido_ate');
            $table->unsignedBigInteger('enviado_por')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestampTz('substituido_em')->nullable();
            // Último aviso de vencimento enviado (30, 15, 7 ou 0 dias): não repete.
            $table->smallInteger('ultimo_aviso_dias')->nullable();
            $table->timestamps();

            $table->foreign(['conta_id', 'empresa_id'])->references(['conta_id', 'id'])->on('empresas')->cascadeOnDelete();
            $table->index(['valido_ate']);
        });

        DB::statement('CREATE UNIQUE INDEX certificados_um_ativo ON certificados (empresa_id) WHERE ativo');
        DB::statement("ALTER TABLE certificados ADD CONSTRAINT certificados_cnpj_check CHECK (cnpj_titular ~ '^[0-9]{14}$')");
    }

    public function down(): void
    {
        Schema::dropIfExists('certificados');
    }
};
