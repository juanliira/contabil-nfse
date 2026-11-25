<?php

declare(strict_types=1);

namespace App\Services\Nota;

use App\Enums\Auditoria\AcaoAuditoriaEnum;
use App\Enums\Nota\StatusNotaEnum;
use App\Enums\Nota\TipoEventoNotaEnum;
use App\Exceptions\Nota\TransicaoInvalidaException;
use App\Models\NotaFiscal;
use App\Repositories\Nota\Contracts\NotaFiscalRepositoryInterface;
use App\Support\Auditoria\EventoAuditoria;

/**
 * Única porta para mudar o status (§7.2): confere a transição, grava os campos,
 * a linha do tempo e a auditoria, inclusive em fila.
 */
final readonly class TransicaoNota
{
    public function __construct(private NotaFiscalRepositoryInterface $notas) {}

    /**
     * @param  array<string, mixed>  $campos
     * @param  array<string, mixed>  $detalhe  só códigos e situação
     *
     * @throws TransicaoInvalidaException
     */
    public function aplicar(NotaFiscal $nota, StatusNotaEnum $novo, TipoEventoNotaEnum $evento, array $campos = [], array $detalhe = [], ?int $userId = null): NotaFiscal
    {
        $anterior = $nota->status;
        if (!$anterior->podeIrPara($novo)) {
            throw new TransicaoInvalidaException($anterior, $novo);
        }

        $nota = $this->notas->atualizar($nota, [...$campos, 'status' => $novo]);
        $this->notas->registrarEvento($nota, $evento, $anterior, $novo, $detalhe, $userId);
        EventoAuditoria::registrar($nota, AcaoAuditoriaEnum::NOTA_STATUS_ALTERADO, ['status' => $anterior->value], ['status' => $novo->value]);

        return $nota;
    }
}
