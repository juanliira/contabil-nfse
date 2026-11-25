<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Notas fiscais (ESPECIFICACAO §7 e §10). FKs compostas (conta_id, ...): o banco
 * recusa ligar nota, tomador ou atividade de outro escritório. CHECK nos status,
 * tipos e valores; índices únicos garantem RN2 (número) e RN3 (referência).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            // D15: resposta do convênio no ADN (null = ainda não consultado).
            $table->boolean('emissor_nacional')->nullable();
            $table->timestamp('emissor_nacional_consultado_em')->nullable();
        });

        Schema::create('tomadores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conta_id');
            $table->unsignedBigInteger('empresa_id');
            $table->string('tipo', 10);
            $table->string('documento', 14);
            $table->string('nome', 300);
            $table->string('email', 255)->nullable();
            $table->jsonb('endereco')->nullable();
            $table->timestamp('ultimo_uso_em')->nullable();
            $table->timestamps();

            $table->foreign(['conta_id', 'empresa_id'])->references(['conta_id', 'id'])->on('empresas')->cascadeOnDelete();
            $table->unique(['conta_id', 'id']);
            $table->unique(['empresa_id', 'documento']);
            $table->index(['empresa_id', 'ultimo_uso_em']);
        });
        DB::statement("ALTER TABLE tomadores ADD CONSTRAINT tomadores_tipo_check CHECK (tipo IN ('cnpj','cpf'))");
        DB::statement("ALTER TABLE tomadores ADD CONSTRAINT tomadores_documento_check CHECK ((tipo = 'cnpj' AND documento ~ '^[0-9]{14}$') OR (tipo = 'cpf' AND documento ~ '^[0-9]{11}$'))");

        Schema::create('notas_fiscais', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conta_id');
            $table->unsignedBigInteger('empresa_id');
            $table->unsignedBigInteger('tomador_id')->nullable();
            $table->unsignedBigInteger('atividade_id')->nullable();
            $table->string('referencia', 100);
            $table->string('status', 20);
            $table->string('ambiente', 20);
            $table->string('serie_dps', 5);
            $table->unsignedBigInteger('numero_dps');
            $table->string('id_dps', 45);
            $table->date('competencia');
            $table->decimal('valor_servico', 12, 2);
            $table->text('descricao');
            $table->boolean('iss_retido')->default(false);
            $table->decimal('aliquota_efetiva', 7, 4);
            $table->decimal('imposto_estimado', 12, 2);
            $table->decimal('valor_liquido', 12, 2)->nullable();
            // Cópias do momento da emissão (RN9).
            $table->jsonb('dados_fiscais');
            $table->jsonb('tomador_snapshot')->nullable();
            $table->string('chave_acesso', 50)->nullable();
            $table->string('numero_nfse', 15)->nullable();
            $table->string('xml_caminho', 255)->nullable();
            $table->string('pdf_caminho', 255)->nullable();
            $table->string('rejeicao_codigo', 60)->nullable();
            $table->text('rejeicao_mensagem')->nullable();
            $table->jsonb('erros')->nullable();
            $table->timestamp('enviada_em')->nullable();
            $table->timestamp('proxima_consulta_em')->nullable();
            $table->unsignedSmallInteger('tentativas_consulta')->default(0);
            $table->timestamp('autorizada_em')->nullable();
            $table->unsignedBigInteger('emitida_por')->nullable();
            $table->timestamps();

            $table->foreign(['conta_id', 'empresa_id'])->references(['conta_id', 'id'])->on('empresas')->restrictOnDelete();
            $table->foreign('emitida_por')->references('id')->on('users')->nullOnDelete();
            $table->unique(['conta_id', 'id']);
            $table->unique(['empresa_id', 'referencia']);
            $table->unique(['empresa_id', 'serie_dps', 'numero_dps']);
            $table->index(['empresa_id', 'competencia', 'status']);
            $table->index(['conta_id', 'created_at']);
        });
        // SET NULL só na coluna do vínculo: anular o conta_id junto quebraria o NOT NULL (Postgres 15+).
        DB::statement('ALTER TABLE notas_fiscais ADD CONSTRAINT notas_tomador_fk FOREIGN KEY (conta_id, tomador_id) REFERENCES tomadores (conta_id, id) ON DELETE SET NULL (tomador_id)');
        DB::statement('ALTER TABLE notas_fiscais ADD CONSTRAINT notas_atividade_fk FOREIGN KEY (conta_id, atividade_id) REFERENCES atividades (conta_id, id) ON DELETE SET NULL (atividade_id)');
        DB::statement("ALTER TABLE notas_fiscais ADD CONSTRAINT notas_status_check CHECK (status IN ('agendada','processando','incerta','autorizada','rejeitada','cancelada','substituida'))");
        DB::statement("ALTER TABLE notas_fiscais ADD CONSTRAINT notas_ambiente_check CHECK (ambiente IN ('producao_restrita','producao'))");
        DB::statement('ALTER TABLE notas_fiscais ADD CONSTRAINT notas_valor_check CHECK (valor_servico > 0 AND imposto_estimado >= 0)');
        DB::statement('ALTER TABLE notas_fiscais ADD CONSTRAINT notas_numero_check CHECK (numero_dps >= 1)');
        // Nota autorizada sempre tem chave: o banco recusa "autorizada" pela metade.
        DB::statement("ALTER TABLE notas_fiscais ADD CONSTRAINT notas_autorizada_check CHECK (status NOT IN ('autorizada','cancelada','substituida') OR chave_acesso IS NOT NULL)");
        DB::statement("CREATE INDEX notas_incertas_vencidas ON notas_fiscais (proxima_consulta_em) WHERE status = 'incerta'");

        Schema::create('nota_eventos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conta_id');
            $table->unsignedBigInteger('nota_id');
            $table->string('tipo', 40);
            $table->string('status_anterior', 20)->nullable();
            $table->string('status_novo', 20)->nullable();
            // Só códigos e situação: nada de tomador, valor ou XML.
            $table->jsonb('detalhe')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign(['conta_id', 'nota_id'])->references(['conta_id', 'id'])->on('notas_fiscais')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->index(['nota_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nota_eventos');
        Schema::dropIfExists('notas_fiscais');
        Schema::dropIfExists('tomadores');
        Schema::table('empresas', function (Blueprint $table) {
            $table->dropColumn(['emissor_nacional', 'emissor_nacional_consultado_em']);
        });
    }
};
