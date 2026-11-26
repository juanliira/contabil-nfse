<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Exclusão durável de objetos do bucket (parecer de segurança, Lote 1). Sem FK para contas
        // de propósito: apagar a conta não pode apagar a pendência e deixar o objeto órfão.
        Schema::create('arquivos_a_apagar', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conta_id');
            $table->string('caminho', 300)->unique();
            // envio: intenção gravada antes do put(), vira lixo se o registro não se confirmar.
            // exclusao: o registro já saiu do banco, falta o objeto.
            $table->string('motivo', 20);
            $table->timestampTz('apagar_a_partir_de');
            $table->timestampTz('proxima_tentativa_em');
            $table->unsignedSmallInteger('tentativas')->default(0);
            $table->string('ultimo_erro', 200)->nullable();
            $table->timestampsTz();
            $table->index('proxima_tentativa_em');
        });
        DB::statement("ALTER TABLE arquivos_a_apagar ADD CONSTRAINT arquivos_a_apagar_motivo_check CHECK (motivo IN ('envio', 'exclusao'))");

        // Versão monotônica da senha: todo link de redefinição carrega a versão em que nasceu.
        // Trocar a senha incrementa e invalida, no banco, todos os links anteriores.
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('versao_senha')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('versao_senha'));
        Schema::dropIfExists('arquivos_a_apagar');
    }
};
