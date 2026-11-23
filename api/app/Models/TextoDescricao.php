<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\PertenceAConta;
use Illuminate\Database\Eloquent\Model;

/**
 * Texto de descrição salvo, com variáveis como {mes} e {ano} (ESPECIFICACAO M2).
 *
 * @property int $id
 * @property int $conta_id
 * @property int $empresa_id
 * @property string $titulo
 * @property string $texto
 */
class TextoDescricao extends Model
{
    use PertenceAConta;

    protected $table = 'textos_descricao';

    protected $fillable = ['conta_id', 'empresa_id', 'titulo', 'texto'];
}
