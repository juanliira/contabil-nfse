<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('sanctum:prune-expired --hours=24')->daily();
// Guarda legal dos registros de acesso (config/legal.php).
Schedule::command('acessos:limpar')->dailyAt('04:00');
// Certificado A1 (ESPECIFICACAO §8): avisos de vencimento e limpeza dos trocados.
Schedule::command('certificados:avisar-vencimento')->dailyAt('08:00');
Schedule::command('certificados:apagar-substituidos')->dailyAt('04:20');
// RN4: notas incertas são decididas por consulta à Sefin, nunca por reenvio às cegas.
Schedule::command('notas:consultar-incertas')->everyMinute()->withoutOverlapping();
