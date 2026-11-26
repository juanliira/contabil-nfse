<?php

declare(strict_types=1);

namespace Tests\Concerns;

use Illuminate\Foundation\Testing\RefreshDatabaseState;
use PDO;

/**
 * Teste sem a transação externa do RefreshDatabase: cada commit é um commit de
 * verdade, visível para outras conexões e processos. Por isso cada teste parte
 * de um banco recriado e, no fim, marca o banco como sujo para o próximo teste
 * (deste tipo ou com RefreshDatabase) recriá-lo também.
 */
trait ComCommitsReais
{
    /** Chamado pelo Laravel antes de cada teste (setUp + nome do trait). */
    protected function setUpComCommitsReais(): void
    {
        if (!RefreshDatabaseState::$migrated) {
            $this->artisan('migrate:fresh');
        }
        RefreshDatabaseState::$migrated = true;

        $this->beforeApplicationDestroyed(function (): void {
            RefreshDatabaseState::$migrated = false;
        });
    }

    /** Conexão independente da aplicação: outra sessão do PostgreSQL. */
    protected function outraConexao(): PDO
    {
        $c = config('database.connections.'.config('database.default'));

        return new PDO("pgsql:host={$c['host']};port={$c['port']};dbname={$c['database']}", $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    }
}
