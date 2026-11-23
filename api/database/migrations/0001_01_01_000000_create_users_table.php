<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            // Usuário pertence a uma única conta (ESPECIFICACAO §2).
            $table->foreignId('conta_id')->constrained('contas')->cascadeOnDelete();
            // Lado do usuário, fixado na criação (escritorio | cliente).
            $table->string('tipo', 20);
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            // Nulo enquanto o convite não for aceito.
            $table->string('password')->nullable();
            $table->string('telefone', 20)->nullable();
            $table->string('status', 20)->default('ativo');

            // Verificação em duas etapas (TOTP). Segredo cifrado com o APP_KEY; os códigos
            // de recuperação ficam só como HMAC. Ativa quando `totp_confirmado_em` existe.
            $table->text('totp_segredo')->nullable();
            $table->timestampTz('totp_confirmado_em')->nullable();
            // Último passo de 30 s aceito: o mesmo código não serve duas vezes.
            $table->unsignedBigInteger('totp_ultimo_passo')->nullable();
            $table->jsonb('codigos_recuperacao')->nullable();

            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['conta_id', 'status']);
            $table->unique(['conta_id', 'id']);
        });

        DB::statement("ALTER TABLE users ADD CONSTRAINT users_tipo_check CHECK (tipo IN ('escritorio','cliente'))");
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_status_check CHECK (status IN ('convidado','ativo','inativo'))");

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
