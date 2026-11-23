<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Prova do aceite dos Termos de Uso e da Política de Privacidade (LGPD, art. 8º, § 2º:
 * o ônus de provar o consentimento é do controlador). Nulo em quem se cadastrou antes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestampTz('aceitou_termos_em')->nullable();
            $table->string('versao_termos', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['aceitou_termos_em', 'versao_termos']);
        });
    }
};
