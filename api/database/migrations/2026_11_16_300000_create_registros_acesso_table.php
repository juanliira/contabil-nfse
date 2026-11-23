<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Registros de acesso à aplicação (Marco Civil da Internet, art. 15): data/hora, IP e
 * usuário de cada login, falha, logout, verificação em duas etapas e reautenticação. Só se acrescenta; o comando `acessos:limpar`
 * apaga o que passou do prazo de guarda. Não é exposto por rota da API.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registros_acesso', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conta_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            // E-mail digitado, só nas falhas (login de quem não existe não tem user_id).
            $table->string('email_tentado', 190)->nullable();
            $table->string('evento', 30);
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestampTz('criado_em')->useCurrent();

            $table->index('criado_em');
            $table->index(['conta_id', 'criado_em']);
            $table->index(['user_id', 'criado_em']);
        });

        DB::statement("ALTER TABLE registros_acesso ADD CONSTRAINT registros_acesso_evento_check CHECK (evento IN ('login','falha','logout','duas_etapas_falha','reautenticacao','reautenticacao_falha'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('registros_acesso');
    }
};
