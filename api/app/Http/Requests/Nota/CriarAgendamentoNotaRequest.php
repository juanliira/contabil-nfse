<?php

declare(strict_types=1);

namespace App\Http\Requests\Nota;

class CriarAgendamentoNotaRequest extends EmitirNotaRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'atividadeId' => ['required', 'integer'],
            'competencia' => ['prohibited'],
            'diaDoMes' => ['required', 'integer', 'min:1', 'max:31'],
            'inicio' => ['nullable', 'date_format:Y-m-d'],
            'fim' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today', ...($this->filled('inicio') ? ['after_or_equal:inicio'] : [])],
        ];
    }
}
