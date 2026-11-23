<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Enums\Usuario\StatusUsuarioEnum;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Regras que dependem da conta da rota (`verificar.conta`). Um id de outra conta
 * falha na validação, sem revelar que existe.
 */
trait RegrasDaConta
{
    protected function usuarioAtivoDaConta(): Exists
    {
        return Rule::exists('users', 'id')
            ->where('conta_id', $this->conta()->id)
            ->where('status', StatusUsuarioEnum::ATIVO->value)
            ->whereNull('deleted_at');
    }
}
