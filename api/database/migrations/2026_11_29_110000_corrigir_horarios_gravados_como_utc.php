<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // O ambiente anterior interpretava a hora civil de São Paulo como UTC.
        // A validade do A1 vinha do OpenSSL em UTC, e registros_acesso usava o relógio do banco.
        foreach ([
            'users' => ['totp_confirmado_em', 'aceitou_termos_em'],
            'certificados' => ['substituido_em'],
            'contextos_emissao' => ['convenio_consultado_em'],
            'notas_fiscais' => ['primeiro_envio_em', 'reconciliar_cancelamento_em', 'recuperar_xml_em'],
            'arquivos_a_apagar' => ['apagar_a_partir_de', 'proxima_tentativa_em', 'created_at', 'updated_at'],
        ] as $tabela => $colunas) {
            $campos = [];
            foreach ($colunas as $coluna) {
                $campos[$coluna] = DB::raw("{$coluna} AT TIME ZONE 'UTC' AT TIME ZONE 'America/Sao_Paulo'");
            }
            DB::table($tabela)->where(function ($query) use ($colunas): void {
                foreach ($colunas as $coluna) {
                    $query->orWhereNotNull($coluna);
                }
            })->update($campos);
        }
    }

    public function down(): void
    {
        throw new LogicException('A correção de fuso exige restaurar o backup para desfazer a migração.');
    }
};
