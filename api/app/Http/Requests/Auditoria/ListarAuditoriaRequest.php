<?php

declare(strict_types=1);

namespace App\Http\Requests\Auditoria;

use App\Enums\Auditoria\AcaoAuditoriaEnum;
use App\Enums\Auditoria\TipoRegistroAuditoriaEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListarAuditoriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo' => ['nullable', Rule::enum(TipoRegistroAuditoriaEnum::class)],
            'acao' => ['nullable', Rule::enum(AcaoAuditoriaEnum::class)],
            'usuarioId' => ['nullable', 'integer'],
            'de' => ['nullable', 'date_format:Y-m-d'],
            'ate' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:de'],
            'page' => ['nullable', 'integer', 'min:1'],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /** @return array<string, mixed> */
    public function filtros(): array
    {
        return array_filter([
            'tipo' => $this->validated('tipo'),
            'acao' => $this->validated('acao'),
            'usuarioId' => $this->validated('usuarioId') !== null ? (int) $this->validated('usuarioId') : null,
            'de' => $this->validated('de'),
            'ate' => $this->validated('ate'),
        ], fn ($v) => $v !== null);
    }
}
