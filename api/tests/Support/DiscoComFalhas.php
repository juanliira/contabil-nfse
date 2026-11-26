<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Disco fake que simula o bucket fora do ar, do jeito que o disco real responde
 * com `throw => false`: gravação e exclusão voltam false, sem exceção.
 */
final class DiscoComFalhas extends FilesystemAdapter
{
    public bool $gravacaoFalha = false;

    public bool $exclusaoFalha = false;

    public int $exclusoesTentadas = 0;

    /** Nível de transação aberto no momento de cada exclusão (0 = depois do commit). */
    public array $niveisNaExclusao = [];

    public static function no(string $nome): self
    {
        $fake = Storage::fake($nome);
        $disco = new self($fake->getDriver(), $fake->getAdapter(), $fake->getConfig());
        Storage::set($nome, $disco);

        return $disco;
    }

    public function put($path, $contents, $options = [])
    {
        return $this->gravacaoFalha ? false : parent::put($path, $contents, $options);
    }

    public function delete($paths)
    {
        $this->exclusoesTentadas++;
        $this->niveisNaExclusao[] = DB::transactionLevel();

        return $this->exclusaoFalha ? false : parent::delete($paths);
    }
}
