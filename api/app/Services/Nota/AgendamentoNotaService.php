<?php

declare(strict_types=1);

namespace App\Services\Nota;

use App\Data\Nota\EmitirNotaData;
use App\Enums\Conta\StatusContaEnum;
use App\Enums\Nota\StatusNotaEnum;
use App\Enums\Permissao\PermissoesEnum;
use App\Exceptions\BusinessException;
use App\Exceptions\Nota\DadosNotaInvalidosException;
use App\Exceptions\NotFoundException;
use App\Models\AgendamentoNota;
use App\Models\Empresa;
use App\Models\User;
use App\Repositories\Empresa\Contracts\EmpresaRepositoryInterface;
use App\Support\Tenancy\ContextoConta;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final readonly class AgendamentoNotaService
{
    public function __construct(
        private EmpresaRepositoryInterface $empresas,
        private NotaFiscalService $notas,
        private ContextoConta $contexto,
    ) {}

    public function visiveis(User $usuario): Builder
    {
        return AgendamentoNota::query()->whereIn('empresa_id', $this->empresas->idsVisiveis($usuario))
            ->with(['empresa', 'ultimaNota']);
    }

    public function pendencias(User $usuario, ?Empresa $empresa = null): Collection
    {
        return $this->visiveis($usuario)
            ->when($empresa !== null, fn (Builder $q) => $q->where('empresa_id', $empresa->id))
            ->where(fn (Builder $q) => $q->whereNotNull('falha')->orWhereHas('ultimaNota', fn (Builder $n) => $n
                ->whereColumn('notas_fiscais.competencia', 'agendamentos_nota.ultima_competencia')
                ->where(fn (Builder $s) => $s->where('status', StatusNotaEnum::REJEITADA->value)
                    ->orWhere(fn (Builder $i) => $i->where('status', StatusNotaEnum::INCERTA->value)->whereNull('proxima_consulta_em')))))
            ->orderByDesc('updated_at')->limit(5)->get();
    }

    public function criar(User $usuario, Empresa $empresa, EmitirNotaData $dados, int $dia, ?string $inicio, ?string $fim): AgendamentoNota
    {
        $chave = ['conta_id' => $empresa->conta_id, 'empresa_id' => $empresa->id, 'referencia' => $dados->referencia];
        if (($existente = AgendamentoNota::query()->where($chave)->first()) !== null) {
            return $existente->load(['empresa', 'ultimaNota']);
        }

        $hoje = CarbonImmutable::today(config('app.timezone'));
        $inicio = $inicio === null ? $hoje : CarbonImmutable::parse($inicio, $hoje->timezone);
        $limite = $fim === null ? null : CarbonImmutable::parse($fim, $hoje->timezone);
        $proxima = $this->proxima($dia, $inicio->max($hoje), $limite);
        if ($proxima === null) {
            throw new DadosNotaInvalidosException('O período informado não contém uma data de emissão.');
        }
        $this->notas->validarPedido($empresa, $dados);
        $agenda = AgendamentoNota::query()->firstOrCreate($chave, [
            'autor_id' => $usuario->id,
            'ambiente' => $empresa->ambiente_emissao,
            'cnpj' => $empresa->cnpj,
            'pedido' => [
                'tomador' => $dados->tomador,
                'atividadeId' => $dados->atividadeId,
                'valor' => $dados->valor,
                'descricao' => $dados->descricao,
                'issRetido' => $dados->issRetido,
                'obra' => $dados->obra,
                'municipioPrestacaoIbge' => $dados->municipioPrestacaoIbge,
            ],
            'dia_do_mes' => $dia,
            'inicio' => $inicio,
            'fim' => $limite,
            'proxima_emissao' => $proxima,
        ]);

        return $agenda->load(['empresa', 'ultimaNota']);
    }

    public function alterarPausa(User $usuario, Empresa $empresa, int $id, bool $pausado): AgendamentoNota
    {
        return DB::transaction(function () use ($usuario, $empresa, $id, $pausado): AgendamentoNota {
            $agenda = AgendamentoNota::query()->where('empresa_id', $empresa->id)->lockForUpdate()->find($id)
                ?? throw new NotFoundException('Agendamento não encontrado.', 'AGENDAMENTO_NAO_ENCONTRADO');
            if ($pausado !== ($agenda->pausado_em !== null)) {
                if ($pausado) {
                    $agenda->update(['pausado_em' => now()]);
                } else {
                    $this->exigirMesmoEmissor($agenda, $empresa);
                    $hoje = CarbonImmutable::today(config('app.timezone'));
                    $aPartir = $agenda->proxima_emissao?->max($hoje);
                    $proxima = $aPartir === null ? null : $this->proxima($agenda->dia_do_mes, $aPartir, $agenda->fim);
                    if ($proxima === null) {
                        throw new DadosNotaInvalidosException('O período deste agendamento já terminou.');
                    }
                    $agenda->update(['pausado_em' => null, 'autor_id' => $usuario->id, 'proxima_emissao' => $proxima]);
                }
            }

            return $agenda->load(['empresa', 'ultimaNota']);
        });
    }

    /** Executa no máximo uma competência desta série. O lock é compartilhado com a pausa. */
    public function executar(int $id, CarbonImmutable $hoje): void
    {
        DB::transaction(function () use ($id, $hoje): void {
            $agenda = AgendamentoNota::query()->withoutGlobalScopes()->lockForUpdate()->find($id);
            if ($agenda === null || $agenda->pausado_em !== null || $agenda->proxima_emissao === null || $agenda->proxima_emissao->gt($hoje)) {
                return;
            }

            $data = $agenda->proxima_emissao;
            if (!$data->isSameMonth($hoje) || ($agenda->fim !== null && $hoje->gt($agenda->fim))) {
                $data = $this->proxima($agenda->dia_do_mes, $hoje, $agenda->fim);
                if ($data === null || !$data->isSameDay($hoje)) {
                    $agenda->update([
                        'proxima_emissao' => $data,
                        'falha' => 'A data programada passou sem emissão. Confira a competência antes de emitir manualmente.',
                    ]);

                    return;
                }
            }

            $equipeAnterior = getPermissionsTeamId();
            try {
                $this->emitir($agenda, $data);
                $falha = null;
            } catch (BusinessException $e) {
                $falha = $e->getMessage();
            } catch (NotFoundException) {
                $falha = 'A empresa ou a atividade deixou de estar disponível para este agendamento.';
            } finally {
                $this->contexto->limpar();
                setPermissionsTeamId($equipeAnterior);
            }

            $agenda->update([
                'ultima_competencia' => $data,
                'proxima_emissao' => $this->proxima($agenda->dia_do_mes, $data->startOfMonth()->addMonth(), $agenda->fim),
                'falha' => $falha,
            ]);
        });
    }

    private function emitir(AgendamentoNota $agenda, CarbonImmutable $data): void
    {
        $conta = $agenda->conta;
        if ($conta->status !== StatusContaEnum::ATIVA) {
            throw new DadosNotaInvalidosException('A conta está suspensa.');
        }

        $this->contexto->definir($conta);
        $autor = User::query()->where('conta_id', $agenda->conta_id)->find($agenda->autor_id);
        if ($autor === null || !$autor->estaAtivo() || !$autor->hasVerifiedEmail() || $autor->precisaConfigurarDuasEtapas()
            || !$autor->hasPermissionTo(PermissoesEnum::NOTAS_EMITIR->value)) {
            throw new DadosNotaInvalidosException('A autorização do responsável pela emissão deixou de ser válida.');
        }
        $empresa = $this->empresas->buscarVisivel($autor, $agenda->empresa_id);
        $this->exigirMesmoEmissor($agenda, $empresa);

        $pedido = $agenda->pedido;
        $descricao = strtr($pedido['descricao'], [
            '{mes}' => $data->locale('pt_BR')->translatedFormat('F'),
            '{ano}' => $data->format('Y'),
            '{mes_anterior}' => $data->subMonthNoOverflow()->locale('pt_BR')->translatedFormat('F'),
            '{competencia}' => $data->format('m/Y'),
        ]);
        if (mb_strlen($descricao) > 2000) {
            throw new DadosNotaInvalidosException('A descrição com as variáveis preenchidas excede 2.000 caracteres.');
        }

        $this->notas->emitir($autor, $empresa, new EmitirNotaData(...array_replace($pedido, [
            'referencia' => "agendamento:{$agenda->id}:".$data->format('Y-m'),
            'descricao' => $descricao,
            'competencia' => $data,
            'agendamentoId' => $agenda->id,
        ])));
    }

    private function exigirMesmoEmissor(AgendamentoNota $agenda, Empresa $empresa): void
    {
        if ($empresa->ambiente_emissao !== $agenda->ambiente || $empresa->cnpj !== $agenda->cnpj) {
            throw new DadosNotaInvalidosException('O ambiente ou o CNPJ da empresa mudou. Revise e crie um agendamento para a configuração atual.');
        }
    }

    private function proxima(int $dia, CarbonImmutable $aPartir, ?CarbonImmutable $fim): ?CarbonImmutable
    {
        $mes = $aPartir->startOfMonth();
        $data = $mes->day(min($dia, $mes->daysInMonth));
        if ($data->lt($aPartir)) {
            $mes = $mes->addMonth();
            $data = $mes->day(min($dia, $mes->daysInMonth));
        }

        return $fim !== null && $data->gt($fim) ? null : $data;
    }
}
