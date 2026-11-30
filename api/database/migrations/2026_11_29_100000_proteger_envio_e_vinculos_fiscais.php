<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const array VINCULOS = [
        ['notas_tomador_fk', 'tomador_id', 'tomadores'],
        ['notas_atividade_fk', 'atividade_id', 'atividades'],
        ['notas_substitui_fk', 'substitui_nota_id', 'notas_fiscais'],
    ];

    public function up(): void
    {
        Schema::table('notas_fiscais', function (Blueprint $table) {
            $table->timestamp('email_envio_iniciado_em')->nullable();
            $table->string('evento_substituicao_caminho')->nullable();
            $table->timestampTz('recuperar_evento_substituicao_em')->nullable()->index();
        });
        DB::table('notas_fiscais')->where('status', 'substituida')->whereNotNull('chave_acesso')
            ->update(['recuperar_evento_substituicao_em' => DB::raw('CURRENT_TIMESTAMP')]);

        foreach (self::VINCULOS as [$fk, $coluna, $tabela]) {
            Schema::table($tabela, fn (Blueprint $table) => $table->unique(['conta_id', 'empresa_id', 'id']));
            DB::statement("ALTER TABLE notas_fiscais DROP CONSTRAINT {$fk},
                ADD CONSTRAINT {$fk} FOREIGN KEY (conta_id, empresa_id, {$coluna})
                REFERENCES {$tabela} (conta_id, empresa_id, id) ON DELETE SET NULL ({$coluna})");
        }

        foreach (['model_has_roles', 'model_has_permissions'] as $tabela) {
            DB::table($tabela)->where('model_type', (new User)->getMorphClass())
                ->whereNotIn('model_id', DB::table('users')->select('id'))->delete();
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        foreach (self::VINCULOS as [$fk, $coluna, $tabela]) {
            DB::statement("ALTER TABLE notas_fiscais DROP CONSTRAINT {$fk},
                ADD CONSTRAINT {$fk} FOREIGN KEY (conta_id, {$coluna})
                REFERENCES {$tabela} (conta_id, id) ON DELETE SET NULL ({$coluna})");
            Schema::table($tabela, fn (Blueprint $table) => $table->dropUnique(['conta_id', 'empresa_id', 'id']));
        }
        Schema::table('notas_fiscais', fn (Blueprint $table) => $table->dropColumn([
            'email_envio_iniciado_em', 'evento_substituicao_caminho', 'recuperar_evento_substituicao_em',
        ]));
    }
};
