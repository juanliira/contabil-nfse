<?php

declare(strict_types=1);

namespace App\Services\Fiscal;

use Illuminate\Support\Str;

/**
 * Catálogo oficial (Etapa 4B, resources/fiscal/catalogo): lista nacional de
 * serviços, NBS e a ligação subitem x NBS. Só leitura; os arquivos são lidos
 * uma vez por processo.
 */
final class CatalogoFiscal
{
    /** @var array<string, array{codigo: string, item: string, descricao: string}> */
    private array $servicos = [];

    /** @var array<string, string> NBS => descrição */
    private array $nbs = [];

    /** @var array<string, list<string>> item da LC 116 => NBS */
    private array $itemNbs = [];

    /** @var array<string, string> versão das fontes */
    private array $fontes = [];

    private bool $carregado = false;

    /**
     * Busca por código (com ou sem pontos) ou por palavras da descrição, sem acento.
     *
     * @return list<array{codigo: string, item: string, descricao: string}>
     */
    public function buscarServicos(string $termo, int $limite = 20): array
    {
        $this->carregar();
        $digitos = preg_replace('/\D/', '', $termo);
        $palavras = array_filter(explode(' ', $this->normalizar($termo)), fn (string $p) => mb_strlen($p) >= 2);

        if ($digitos === '' && $palavras === []) {
            return [];
        }

        $achados = array_filter($this->servicos, function (array $s) use ($digitos, $palavras): bool {
            if ($digitos !== '' && strlen($digitos) >= 2 && str_starts_with($s['codigo'], $digitos)) {
                return true;
            }
            $texto = $this->normalizar($s['descricao']);

            return $palavras !== [] && array_all($palavras, fn (string $p) => str_contains($texto, $p));
        });

        return array_slice(array_values($achados), 0, $limite);
    }

    /** @return ?array{codigo: string, item: string, descricao: string} */
    public function servico(string $codigo): ?array
    {
        $this->carregar();

        return $this->servicos[$codigo] ?? null;
    }

    /**
     * NBS ligados ao subitem (vazio quando a fonte não liga nenhum).
     *
     * @return list<array{codigo: string, descricao: string}>
     */
    public function nbsDoItem(string $item): array
    {
        $this->carregar();

        return array_map(fn (string $c) => ['codigo' => $c, 'descricao' => $this->nbs[$c] ?? ''], $this->itemNbs[$item] ?? []);
    }

    public function nbsExiste(string $codigo): bool
    {
        $this->carregar();

        return isset($this->nbs[$codigo]);
    }

    /** NBS combina com o subitem? Sem ligação na fonte para o subitem, basta o NBS existir. */
    public function nbsCombina(string $item, string $nbs): bool
    {
        $this->carregar();
        $ligados = $this->itemNbs[$item] ?? [];

        return $this->nbsExiste($nbs) && ($ligados === [] || in_array($nbs, $ligados, true));
    }

    /** @return array<string, string> */
    public function fontes(): array
    {
        $this->carregar();

        return $this->fontes;
    }

    private function carregar(): void
    {
        if ($this->carregado) {
            return;
        }

        $servicos = $this->ler('servicos-nacionais.json');
        foreach ($servicos['dados'] as $s) {
            $this->servicos[$s['codigo']] = $s;
        }
        $nbs = $this->ler('nbs.json');
        foreach ($nbs['dados'] as $n) {
            $this->nbs[$n['codigo']] = $n['descricao'];
        }
        $itemNbs = $this->ler('item-nbs.json');
        $this->itemNbs = $itemNbs['dados'];

        $this->fontes = [
            'servicos' => (string) ($servicos['fonte']['arquivo'] ?? ''),
            'itemNbs' => (string) ($itemNbs['fonte']['repositorio'] ?? '').' '.($itemNbs['fonte']['versao'] ?? ''),
        ];
        $this->carregado = true;
    }

    /** @return array<string, mixed> */
    private function ler(string $arquivo): array
    {
        return json_decode((string) file_get_contents(resource_path("fiscal/catalogo/{$arquivo}")), true, flags: JSON_THROW_ON_ERROR);
    }

    private function normalizar(string $texto): string
    {
        return Str::of($texto)->ascii()->lower()->squish()->toString();
    }
}
