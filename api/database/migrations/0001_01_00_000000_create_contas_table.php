<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Conta = escritório de contabilidade (tenant). Tudo de negócio pertence a uma conta.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contas', function (Blueprint $table) {
            $table->id();
            $table->uuid('external_id')->unique();
            $table->string('nome');
            $table->string('cnpj', 14)->nullable(); // só dígitos
            $table->string('email')->nullable();
            $table->string('telefone', 20)->nullable();
            // Logo do escritório, mostrado no portal do cliente.
            $table->string('logo_caminho')->nullable();
            $table->string('status', 20)->default('ativa');
            // Conta de demonstração: nunca confundir com dado real de cliente.
            $table->boolean('demo')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement("ALTER TABLE contas ADD CONSTRAINT contas_status_check CHECK (status IN ('ativa','suspensa'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('contas');
    }
};
