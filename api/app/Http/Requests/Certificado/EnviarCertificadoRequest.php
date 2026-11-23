<?php

declare(strict_types=1);

namespace App\Http\Requests\Certificado;

use Illuminate\Foundation\Http\FormRequest;

/**
 * O tipo real é conferido abrindo o arquivo com a senha (LeitorCertificado);
 * aqui só extensão e tamanho.
 */
class EnviarCertificadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'arquivo' => ['required', 'file', 'extensions:pfx,p12', 'max:'.(int) config('certificado.tamanho_maximo_kb', 100)],
            'senha' => ['required', 'string', 'max:200'],
        ];
    }

    public function attributes(): array
    {
        return ['arquivo' => 'arquivo do certificado', 'senha' => 'senha do certificado'];
    }
}
