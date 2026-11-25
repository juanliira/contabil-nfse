<?php

declare(strict_types=1);

namespace App\Http\Requests\Nota;

use App\Services\Nfse\Evento\MontadorPedidoEvento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CancelarNotaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'codigoMotivo' => ['required', 'string', Rule::in(array_map('strval', array_keys(MontadorPedidoEvento::MOTIVOS_CANCELAMENTO)))],
            // Limites do leiaute (TSMotivo).
            'motivo' => ['required', 'string', 'min:15', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['codigoMotivo' => 'motivo do cancelamento', 'motivo' => 'justificativa'];
    }
}
