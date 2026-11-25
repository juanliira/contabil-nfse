# Catálogo fiscal (Etapa 4B)

Dados oficiais usados na configuração das atividades. O app só lê estes JSON; eles
são gerados por `gerar_catalogo.py` (manutenção, fora do app).

| Arquivo | Conteúdo | Fonte |
|---|---|---|
| `servicos-nacionais.json` | 338 códigos de tributação nacional (6 dígitos), item da LC 116 e descrição | Anexo B da NFS-e: `ANEXO_B-NBS2-LISTA_SERVICO_NACIONAL-SNNFSe-v1.01-20260122.xlsx` (gov.br/nfse, documentação atual), planilha `LISTA.SERV.NAC.` |
| `nbs.json` | NBS de 9 dígitos (o nível que vai na DPS) e descrição | mesmo Anexo B, planilha `LISTA.NBS_v2.0` |
| `item-nbs.json` | Para cada subitem da LC 116, os NBS ligados a ele e vigentes na data da carga | `ReceitaFederal/calculadora-rtc-regime-regular` (MIT, Portaria Cotec nº 342/2026), tabela `CLASSIF_NBS_INDOP_LC` |

Carga de 25/11/2026:
- Anexo B: SHA-256 `e74b0be8ad204e458932efb1716225a3fb5703a84e5475ce5c4c6789d1c61b1a` (também gravado em cada JSON).
- Receita: tag `1.7.2`, commit `39363aa84103c6d58f7e8e76acb2f592691ec382`, base `V0073` (09/11/2026). Vigência dos pares: 25/11/2026.
- Quatro subitens da lista nacional não têm NBS na tabela da Receita: neles, qualquer NBS da lista é aceito.

## Como atualizar
1. Baixar o Anexo B mais novo de gov.br/nfse (documentação atual).
2. Baixar o repositório da Receita numa tag e montar o banco como o Flyway faz, na ordem:
   `sqlite3 calc.db < flyway/sql/criacao/beforeMigrate.sql`, depois `B0001__...sql`, depois cada `manutencao/V*.sql` em ordem de versão (`ls | sort -V`) e por fim `afterMigrate.sql` (ele mesmo confere o resultado).
3. `python3 -I gerar_catalogo.py --anexo-b <xlsx> --banco-receita calc.db --versao-receita "<tag> (commit <sha>, base <Vxxxx>)" --data <AAAA-MM-DD>`
4. Atualizar este LEIA-ME (hashes, versões), rodar `CatalogoFiscalTest` e conferir no diff se algum código usado por empresa sumiu.
