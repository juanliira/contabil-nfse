<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('sanctum:prune-expired --hours=24')->daily();
// Guarda legal dos registros de acesso (config/legal.php).
Schedule::command('acessos:limpar')->dailyAt('04:00');
// Certificado A1 (ESPECIFICACAO §8): avisos de vencimento e limpeza dos trocados.
Schedule::command('certificados:avisar-vencimento')->dailyAt('08:00');
Schedule::command('certificados:apagar-substituidos')->dailyAt('04:20');
// Exclusão durável de arquivos de guias e documentos (ArquivoPrivado): a espera cresce a cada falha.
Schedule::command('arquivos:apagar-pendentes')->everyTenMinutes()->withoutOverlapping();
// RN4: notas incertas são decididas por consulta à Sefin, nunca por reenvio às cegas.
Schedule::command('notas:consultar-incertas')->everyMinute()->withoutOverlapping();

// RN11: também encontra agendamentos criados ou retomados depois das 08h no dia da emissão.
Schedule::command('notas:emitir-agendadas')->everyMinute()->between('08:00', '23:59')->withoutOverlapping(60);
