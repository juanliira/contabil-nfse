<?php

declare(strict_types=1);

namespace App\Http\Requests\Nota;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BaixarZipNotasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ambiente' => ['sometimes', Rule::enum(AmbienteEmissaoEnum::class)],
            'apos' => ['sometimes', 'integer', 'min:1'],
            'de' => ['required', 'date_format:Y-m-d'],
            'ate' => ['required', 'date_format:Y-m-d', 'after_or_equal:de'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v): void {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            $dias = CarbonImmutable::parse((string) $this->input('de'))->diffInDays(CarbonImmutable::parse((string) $this->input('ate')));
            if ($dias > (int) config('nfse.zip_limite_dias', 366)) {
                $v->errors()->add('ate', 'O período do ZIP pode ter no máximo um ano.');
            }
        }];
    }

    public function attributes(): array
    {
        return ['de' => 'início do período', 'ate' => 'fim do período'];
    }
}
