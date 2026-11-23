<?php

declare(strict_types=1);

namespace App\Services\Permissao;

use App\Enums\Auditoria\AcaoAuditoriaEnum;
use App\Enums\Permissao\PapelEnum;
use App\Enums\Permissao\PermissoesEnum;
use App\Models\Conta;
use App\Models\User;
use App\Services\Permissao\Contracts\PapelServiceInterface;
use Illuminate\Support\Facades\Event;
use OwenIt\Auditing\Events\AuditCustom;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Papéis vivem por conta (Spatie teams, `team_id` = `conta_id`). Toda operação
 * fixa o team da conta do usuário antes de ler ou gravar.
 */
readonly class PapelService implements PapelServiceInterface
{
    public function criarPapeisPadrao(Conta $conta): void
    {
        $this->garantirCatalogoDePermissoes();
        setPermissionsTeamId($conta->id);

        foreach (PapelEnum::cases() as $papel) {
            $role = Role::query()->firstOrCreate([
                'name' => $papel->value,
                'guard_name' => 'web',
                'team_id' => $conta->id,
            ]);

            if ($role->wasRecentlyCreated) {
                $role->syncPermissions(PermissoesEnum::paraPapel($papel));
            }
        }
    }

    public function atribuir(User $usuario, PapelEnum $papel): void
    {
        $anterior = $this->papelDe($usuario);
        setPermissionsTeamId($usuario->conta_id);
        $usuario->syncRoles([$papel->value]);
        $usuario->unsetRelation('roles')->unsetRelation('permissions');

        if ($anterior !== $papel) {
            $this->auditarTrocaDePapel($usuario, $anterior, $papel);
        }
    }

    public function papelDe(User $usuario): ?PapelEnum
    {
        setPermissionsTeamId($usuario->conta_id);
        $nome = $usuario->unsetRelation('roles')->getRoleNames()->first();

        return $nome !== null ? PapelEnum::tryFrom($nome) : null;
    }

    public function permissoesDe(User $usuario): array
    {
        setPermissionsTeamId($usuario->conta_id);

        return $usuario->unsetRelation('roles')
            ->unsetRelation('permissions')
            ->getAllPermissions()
            ->pluck('name')
            ->sort()
            ->values()
            ->all();
    }

    /** Papel vive nas tabelas do Spatie, fora do model: registra à parte (§4.5 "User e permissões"). */
    private function auditarTrocaDePapel(User $usuario, ?PapelEnum $anterior, PapelEnum $novo): void
    {
        $usuario->auditEvent = AcaoAuditoriaEnum::PAPEL_ALTERADO->value;
        $usuario->isCustomEvent = true;
        $usuario->auditCustomOld = ['papel' => $anterior?->value];
        $usuario->auditCustomNew = ['papel' => $novo->value];
        Event::dispatch(new AuditCustom($usuario));

        $usuario->isCustomEvent = false;
        $usuario->auditCustomOld = $usuario->auditCustomNew = null;
        $usuario->auditEvent = null;
    }

    private function garantirCatalogoDePermissoes(): void
    {
        $existentes = Permission::query()->pluck('name')->all();
        $faltantes = array_diff(PermissoesEnum::valores(), $existentes);

        foreach ($faltantes as $nome) {
            Permission::query()->create(['name' => $nome, 'guard_name' => 'web']);
        }

        if ($faltantes !== []) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
}
