<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A13: CNPJ alfanumérico (12 caracteres [0-9A-Z] e 2 dígitos verificadores). Os CNPJs
 * numéricos de hoje continuam válidos no mesmo padrão.
 */
return new class extends Migration
{
    private const string CNPJ = '^[0-9A-Z]{12}[0-9]{2}$';

    public function up(): void
    {
        DB::statement('ALTER TABLE empresas DROP CONSTRAINT empresas_cnpj_check, ADD CONSTRAINT empresas_cnpj_check CHECK (cnpj ~ \''.self::CNPJ.'\')');
        DB::statement('ALTER TABLE certificados DROP CONSTRAINT certificados_cnpj_check, ADD CONSTRAINT certificados_cnpj_check CHECK (cnpj_titular ~ \''.self::CNPJ.'\')');
        DB::statement('ALTER TABLE tomadores DROP CONSTRAINT tomadores_documento_check, ADD CONSTRAINT tomadores_documento_check '
            ."CHECK ((tipo = 'cnpj' AND documento ~ '".self::CNPJ."') OR (tipo = 'cpf' AND documento ~ '^[0-9]{11}$'))");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE empresas DROP CONSTRAINT empresas_cnpj_check, ADD CONSTRAINT empresas_cnpj_check CHECK (cnpj ~ '^[0-9]{14}$')");
        DB::statement("ALTER TABLE certificados DROP CONSTRAINT certificados_cnpj_check, ADD CONSTRAINT certificados_cnpj_check CHECK (cnpj_titular ~ '^[0-9]{14}$')");
        DB::statement('ALTER TABLE tomadores DROP CONSTRAINT tomadores_documento_check, ADD CONSTRAINT tomadores_documento_check '
            ."CHECK ((tipo = 'cnpj' AND documento ~ '^[0-9]{14}$') OR (tipo = 'cpf' AND documento ~ '^[0-9]{11}$'))");
    }
};
