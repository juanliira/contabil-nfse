<?php

declare(strict_types=1);

namespace App\Services\Auditoria;

use App\Enums\Auditoria\AcaoAuditoriaEnum;
use App\Enums\Auditoria\TipoRegistroAuditoriaEnum as Tipo;
use App\Models\Atividade;
use App\Models\Auditoria;
use App\Models\Certificado;
use App\Models\Empresa;
use App\Models\User;
use App\Repositories\Auditoria\Contracts\AuditoriaRepositoryInterface;
use App\Services\Auditoria\Contracts\AuditoriaServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Transforma o log do owen-it em linhas legíveis para a tela de auditoria.
 * Cada etapa que audita um model novo acrescenta aqui os rótulos e a descrição.
 */
readonly class AuditoriaService implements AuditoriaServiceInterface
{
    /** Campos técnicos ou já representados por outro. */
    private const OCULTOS = [
        'id', 'conta_id', 'external_id', 'created_at', 'updated_at', 'deleted_at',
        'logo_caminho', 'email_verified_at', 'empresa_id', 'enviado_por', 'regime',
    ];

    private const ROTULOS = [
        'nome' => 'Nome', 'name' => 'Nome', 'email' => 'E-mail', 'telefone' => 'Telefone', 'status' => 'Status',
        'papel' => 'Papel', 'tipo' => 'Tipo', 'cnpj' => 'CNPJ', 'demo' => 'Demonstração',
        'razao_social' => 'Razão social', 'nome_fantasia' => 'Nome fantasia', 'inscricao_municipal' => 'Inscrição municipal',
        'municipio_ibge' => 'Município (IBGE)', 'municipio_nome' => 'Município', 'uf' => 'UF', 'endereco' => 'Endereço',
        'anexo_simples' => 'Anexo do Simples', 'receita_inicial_12m' => 'Receita dos últimos 12 meses', 'serie_dps' => 'Série da DPS',
        'ambiente_emissao' => 'Ambiente de emissão', 'emails_padrao' => 'E-mails padrão', 'ativa' => 'Ativa',
        'codigo_tributacao_nacional' => 'Código de tributação nacional', 'item_lista_servico' => 'Item da lista de serviços',
        'cnae' => 'CNAE', 'nbs' => 'NBS', 'descricao' => 'Descrição', 'padrao' => 'Padrão',
        'cnpj_titular' => 'CNPJ do titular', 'titular' => 'Titular', 'emissor' => 'Emissor', 'numero_serie' => 'Número de série',
        'valido_de' => 'Válido de', 'valido_ate' => 'Válido até', 'ativo' => 'Ativo', 'substituido_em' => 'Substituído em',
    ];

    public function __construct(private AuditoriaRepositoryInterface $repositorio) {}

    public function listar(User $autor, array $filtros, int $pagina, int $porPagina): LengthAwarePaginator
    {
        $tipo = isset($filtros['tipo']) ? Tipo::from($filtros['tipo']) : null;
        $resultado = $this->repositorio->listar($autor->conta_id, [...$filtros, 'classe' => $tipo?->classe()], $pagina, $porPagina);

        return $resultado->through(fn (Auditoria $registro) => $this->formatar($registro));
    }

    private function formatar(Auditoria $registro): array
    {
        $tipo = Tipo::daClasse($registro->auditable_type);
        $acao = AcaoAuditoriaEnum::tryFrom($registro->event);
        $antes = $registro->old_values ?? [];
        $depois = $registro->new_values ?? [];
        $autor = $registro->user;

        $alteracoes = [];
        foreach (array_unique([...array_keys($antes), ...array_keys($depois)]) as $campo) {
            if (in_array($campo, self::OCULTOS, true)) {
                continue;
            }
            $de = $this->valor($tipo, $campo, $antes[$campo] ?? null);
            $para = $this->valor($tipo, $campo, $depois[$campo] ?? null);
            if ($de === $para || ($acao === AcaoAuditoriaEnum::CRIADO && $para === null)) {
                continue;
            }
            $alteracoes[] = ['campo' => $campo, 'rotulo' => self::ROTULOS[$campo] ?? Str::ucfirst(str_replace('_', ' ', $campo)), 'de' => $de, 'para' => $para];
        }

        return [
            'id' => $registro->id,
            'acao' => $registro->event,
            'acaoRotulo' => $acao?->rotulo() ?? $registro->event,
            'tipo' => $tipo?->value,
            'tipoRotulo' => $tipo?->rotulo() ?? class_basename($registro->auditable_type),
            'registroId' => $registro->auditable_id,
            'registroDescricao' => $this->descricao($registro->auditable, [...$antes, ...$depois]),
            'destino' => $this->destino($tipo, $registro->auditable_id, $registro->auditable),
            'usuario' => $autor instanceof User ? ['id' => $autor->id, 'nome' => $autor->name] : null,
            'alteracoes' => $alteracoes,
            'ip' => $registro->ip_address,
            'criadoEm' => $registro->created_at?->toIso8601String(),
        ];
    }

    private function valor(?Tipo $tipo, string $campo, mixed $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        if (is_bool($valor)) {
            return $valor ? 'Sim' : 'Não';
        }
        $enum = $tipo?->enumDoCampo($campo);
        if ($enum !== null && is_string($valor) && ($caso = $enum::tryFrom($valor)) !== null) {
            return method_exists($caso, 'rotulo') ? $caso->rotulo() : $valor;
        }
        if (is_string($valor) && preg_match('/^\d{4}-\d{2}-\d{2}([ T]\d{2}:\d{2})?/', $valor) === 1) {
            if (strlen($valor) === 10) {
                return substr($valor, 8, 2).'/'.substr($valor, 5, 2).'/'.substr($valor, 0, 4);
            }

            return Carbon::parse($valor)->timezone(config('app.timezone'))->format('d/m/Y H:i');
        }
        if (is_array($valor)) {
            $valor = json_encode($valor, JSON_UNESCAPED_UNICODE);
        }

        return Str::limit((string) $valor, 200);
    }

    /** @param  array<string, mixed>  $valores */
    private function descricao(?Model $registro, array $valores): ?string
    {
        return match (true) {
            $registro instanceof User => $registro->name,
            $registro instanceof Empresa => $registro->nomeExibicao(),
            $registro instanceof Atividade => $registro->descricao,
            $registro instanceof Certificado => $registro->titular,
            $registro !== null => $registro->getAttribute('nome'),
            // Excluído: usa o que ficou gravado.
            default => $valores['nome'] ?? $valores['name'] ?? $valores['nome_fantasia'] ?? $valores['razao_social'] ?? $valores['descricao'] ?? $valores['titular'] ?? null,
        };
    }

    /**
     * Para onde o log leva no front (só telas que existem e registros que ainda existem).
     *
     * @return array{tipo: string, id: int}|null
     */
    private function destino(?Tipo $tipo, int $id, ?Model $registro): ?array
    {
        if ($registro === null) {
            return null;
        }

        return match ($tipo) {
            Tipo::USUARIO, Tipo::EMPRESA => ['tipo' => $tipo->value, 'id' => $id],
            Tipo::ATIVIDADE, Tipo::CERTIFICADO => ['tipo' => Tipo::EMPRESA->value, 'id' => (int) $registro->getAttribute('empresa_id')],
            default => null,
        };
    }
}
