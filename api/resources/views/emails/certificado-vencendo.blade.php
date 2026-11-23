<x-mail::message>
# Certificado digital vencendo

O certificado digital A1 de **{{ $empresa }}** {{ $dias === 0 ? 'vence hoje' : "vence em {$dias} dias" }} ({{ $venceEm }}).

Sem certificado válido, não é possível emitir notas fiscais. Renove com a sua certificadora e envie o novo arquivo pelo sistema.

<x-mail::button :url="$link">
Abrir o sistema
</x-mail::button>

Se você já enviou o certificado novo, desconsidere este aviso.
</x-mail::message>
