<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('sanctum:prune-expired --hours=24')->daily();
// Guarda legal dos registros de acesso (config/legal.php).
Schedule::command('acessos:limpar')->dailyAt('04:00');
