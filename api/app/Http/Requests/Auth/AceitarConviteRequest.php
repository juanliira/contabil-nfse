<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class AceitarConviteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function validationData(): array
    {
        return $this->isJson() ? $this->json()->all() : $this->request->all();
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'nome' => ['nullable', 'string', 'max:150'],
            'senha' => ['required', 'confirmed', Password::min(8)],
            'aceiteTermos' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return ['aceiteTermos.accepted' => 'Para entrar na conta, aceite os Termos de Uso e a Política de Privacidade.'];
    }
}
