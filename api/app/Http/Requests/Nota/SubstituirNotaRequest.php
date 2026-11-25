<?php

declare(strict_types=1);

namespace App\Http\Requests\Nota;

use App\Services\Nfse\Dps\SubstituicaoDps;
use Illuminate\Validation\Rule;

/** Os dados da nota nova (como na emissão) mais o motivo da substituição. */
class SubstituirNotaRequest extends EmitirNotaRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'codigoMotivo' => ['required', 'string', Rule::in(array_map('strval', array_keys(SubstituicaoDps::MOTIVOS)))],
            'motivo' => ['required', 'string', 'min:15', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [...parent::attributes(), 'codigoMotivo' => 'motivo da substituição', 'motivo' => 'justificativa'];
    }
}
