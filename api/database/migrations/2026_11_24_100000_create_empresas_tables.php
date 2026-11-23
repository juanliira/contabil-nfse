<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Empresas clientes do escritório e a configuração fiscal que deixa a emissão
 * simples (ESPECIFICACAO M2). FKs compostas (conta_id, ...): o banco recusa
 * vincular registro de outro escritório.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empresas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conta_id')->constrained('contas')->cascadeOnDelete();
            $table->string('cnpj', 14);
            $table->string('razao_social', 200);
            $table->string('nome_fantasia', 200)->nullable();
            $table->string('inscricao_municipal', 30)->nullable();
            // Código IBGE do município (7 dígitos): local de prestação padrão.
            $table->string('municipio_ibge', 7)->nullable();
            $table->string('municipio_nome', 100)->nullable();
            $table->string('uf', 2)->nullable();
            $table->jsonb('endereco')->nullable();
            $table->string('regime', 30)->default('simples_me_epp');
            $table->string('anexo_simples', 5)->nullable();
            // Receita dos 12 meses anteriores ao uso do sistema, para a estimativa (RN8).
            $table->decimal('receita_inicial_12m', 14, 2)->default(0);
            $table->string('serie_dps', 5)->default('1');
            $table->unsignedBigInteger('proximo_numero_dps')->default(1);
            $table->string('ambiente_emissao', 20)->default('producao_restrita');
            $table->jsonb('emails_padrao')->default('[]');
            $table->boolean('ativa')->default(true);
            $table->timestamps();

            $table->unique(['conta_id', 'id']);
            $table->unique(['conta_id', 'cnpj']);
        });

        DB::statement("ALTER TABLE empresas ADD CONSTRAINT empresas_regime_check CHECK (regime IN ('simples_me_epp'))");
        DB::statement("ALTER TABLE empresas ADD CONSTRAINT empresas_anexo_check CHECK (anexo_simples IS NULL OR anexo_simples IN ('III','IV','V'))");
        DB::statement("ALTER TABLE empresas ADD CONSTRAINT empresas_ambiente_check CHECK (ambiente_emissao IN ('producao_restrita','producao'))");
        DB::statement("ALTER TABLE empresas ADD CONSTRAINT empresas_cnpj_check CHECK (cnpj ~ '^[0-9]{14}$')");
        DB::statement('ALTER TABLE empresas ADD CONSTRAINT empresas_numero_dps_check CHECK (proximo_numero_dps >= 1)');
        DB::statement('ALTER TABLE empresas ADD CONSTRAINT empresas_receita_check CHECK (receita_inicial_12m >= 0)');

        // Quais clientes enxergam cada empresa (recorte do cliente, ESPECIFICACAO §2).
        Schema::create('empresa_usuarios', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conta_id');
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();

            $table->foreign(['conta_id', 'empresa_id'])->references(['conta_id', 'id'])->on('empresas')->cascadeOnDelete();
            $table->foreign(['conta_id', 'user_id'])->references(['conta_id', 'id'])->on('users')->cascadeOnDelete();
            $table->unique(['empresa_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::create('atividades', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conta_id');
            $table->unsignedBigInteger('empresa_id');
            // cTribNac da NFS-e nacional: 6 dígitos (item, subitem e desdobro).
            $table->string('codigo_tributacao_nacional', 6);
            $table->string('item_lista_servico', 5); // LC 116, ex.: 01.04
            $table->string('cnae', 7)->nullable();
            $table->string('nbs', 9)->nullable();
            $table->string('descricao', 255);
            $table->boolean('padrao')->default(false);
            $table->timestamps();

            $table->foreign(['conta_id', 'empresa_id'])->references(['conta_id', 'id'])->on('empresas')->cascadeOnDelete();
            $table->unique(['conta_id', 'id']);
            $table->index(['empresa_id']);
        });

        DB::statement("ALTER TABLE atividades ADD CONSTRAINT atividades_ctribnac_check CHECK (codigo_tributacao_nacional ~ '^[0-9]{6}$')");
        DB::statement("ALTER TABLE atividades ADD CONSTRAINT atividades_item_check CHECK (item_lista_servico ~ '^[0-9]{2}\\.[0-9]{2}$')");
        // Uma única atividade padrão por empresa.
        DB::statement('CREATE UNIQUE INDEX atividades_uma_padrao ON atividades (empresa_id) WHERE padrao');

        Schema::create('textos_descricao', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conta_id');
            $table->unsignedBigInteger('empresa_id');
            $table->string('titulo', 80);
            $table->text('texto');
            $table->timestamps();

            $table->foreign(['conta_id', 'empresa_id'])->references(['conta_id', 'id'])->on('empresas')->cascadeOnDelete();
            $table->index(['empresa_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('textos_descricao');
        Schema::dropIfExists('atividades');
        Schema::dropIfExists('empresa_usuarios');
        Schema::dropIfExists('empresas');
    }
};
