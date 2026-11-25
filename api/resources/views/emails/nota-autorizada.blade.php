<x-mail::message>
# Nota fiscal de serviço

{{ $prestador }} emitiu uma NFS-e para você.

@if ($homologacao)
**Nota de teste (ambiente de homologação da Receita), sem valor fiscal.**
@endif

- **Número:** {{ $numero ?? 'em processamento' }}
- **Competência:** {{ $competencia }}
- **Valor do serviço:** {{ $valor }}

O PDF (DANFSe) e o XML estão anexados. A autenticidade pode ser conferida no portal nacional da NFS-e pela chave de acesso:

{{ $chave }}

Este e-mail foi enviado automaticamente; responda diretamente ao prestador em caso de dúvida.
</x-mail::message>
