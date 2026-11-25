<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contextos_emissao', function (Blueprint $table) {
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->string('cnpj', 14);
            $table->string('municipio', 7);
            $table->string('ambiente', 20);
            $table->boolean('informar_im')->nullable();
            $table->boolean('convenio')->nullable();
            $table->timestampTz('convenio_consultado_em')->nullable();
            $table->primary(['empresa_id', 'cnpj', 'municipio', 'ambiente']);
        });

        Schema::table('notas_fiscais', function (Blueprint $table) {
            $table->boolean('bloquear_reenvio')->default(false);
            $table->char('dps_hash', 64)->nullable();
            $table->char('dps_hash_anterior', 64)->nullable();
            $table->timestampTz('primeiro_envio_em')->nullable();
            $table->string('correcao_im_dps', 5)->nullable();
            $table->jsonb('cancelamento_pendente')->nullable();
            $table->timestampTz('reconciliar_cancelamento_em')->nullable()->index();
            $table->timestampTz('recuperar_xml_em')->nullable()->index();
        });

        DB::table('notas_fiscais')->whereNotNull('chave_acesso')->whereNull('xml_caminho')->update(['recuperar_xml_em' => now()]);
        DB::table('notas_fiscais')->where('status', 'cancelada')->whereNull('evento_cancelamento_caminho')->update(['reconciliar_cancelamento_em' => now()]);
        DB::table('notas_fiscais')->whereNotNull('enviada_em')->update(['primeiro_envio_em' => DB::raw('enviada_em')]);

        // As rejeições registradas na própria nota identificam o ambiente da regra antiga de IM.
        DB::statement(<<<'SQL'
            INSERT INTO contextos_emissao (empresa_id, cnpj, municipio, ambiente, informar_im)
            SELECT DISTINCT ON (empresa_id, cnpj, municipio, ambiente)
                empresa_id, dados_fiscais->>'cnpj_prestador' AS cnpj,
                dados_fiscais->>'municipio_emissor' AS municipio, ambiente,
                dados_fiscais->>'correcao_im_dps' = 'E0116'
            FROM notas_fiscais
            WHERE dados_fiscais->>'correcao_im_dps' IN ('E0116', 'E0120')
                AND dados_fiscais->>'cnpj_prestador' IS NOT NULL
                AND dados_fiscais->>'municipio_emissor' IS NOT NULL
            ORDER BY empresa_id, cnpj, municipio, ambiente, id DESC
            ON CONFLICT DO NOTHING
            SQL);
    }

    public function down(): void
    {
        Schema::table('notas_fiscais', function (Blueprint $table) {
            $table->dropColumn(['bloquear_reenvio', 'dps_hash', 'dps_hash_anterior', 'primeiro_envio_em', 'correcao_im_dps', 'cancelamento_pendente', 'reconciliar_cancelamento_em', 'recuperar_xml_em']);
        });
        Schema::dropIfExists('contextos_emissao');
    }
};
