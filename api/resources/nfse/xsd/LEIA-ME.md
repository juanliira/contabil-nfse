# Esquemas XSD oficiais da NFS-e Nacional

Cópias dos pacotes publicados em gov.br/nfse (documentação técnica):

| Pasta | Pacote oficial | Uso |
|---|---|---|
| `producao-restrita-v1.01-20261124/` | esquemas-xsd-producao-restrita-20261124.zip (sha256 `1ca83c1a…902c0`), baixado em 01/12/2026 | Validar a DPS antes de enviar à produção restrita (em uso lá desde 25/11/2026) |
| `producao-restrita-v1.01-20261020/` | NFSe-ESQUEMAS_XSD-PRODREST-v1.01-20261020 | Histórico (variante `v1.01-rtc`, para quando a produção migrar à NT 009) |
| `producao-v1.01-20260209/` | NFSe-ESQUEMAS_XSD-v1.01-20260209 | Validar a DPS antes de enviar à produção |

Ao sair versão nova: baixar o pacote, criar pasta nova com versão e data, apontar
`config/nfse.php` para ela e rodar os testes do montador contra as duas versões.

O pacote de 24/11/2026 mudou só `tiposComplexos` e `tiposSimples`: `indDest` (obrigatório) e `dest`
saíram do grupo IBSCBS e entraram no `infDPS`, logo depois de `toma`. A Sefin passou a recusar a DPS
antiga com E1235 ("invalid child element 'serv' ... expected: 'toma, indDest'"). Copiado sem correções.

## Correções aplicadas (só estas)
- `producao-v1.01-20260209/tiposSimples_v1.01.xsd`, tipo `TSSerieDPS`: o padrão oficial
  `^0{0,4}\d{1,5}$` usa `^` e `$`, que em XSD são caracteres literais (não âncoras), e
  nenhuma série real passa na validação. Trocado pelo padrão que a própria Receita publicou
  no pacote seguinte (`producao-restrita-v1.01-20261020`): `[0-9]{1,4}|[0-8][0-9]{4}`.
  Ao trocar o pacote de produção, conferir se o defeito ainda existe antes de repetir a correção.
