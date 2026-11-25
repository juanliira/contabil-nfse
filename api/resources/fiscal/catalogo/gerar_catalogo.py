"""
Gera o catálogo fiscal (Etapa 4B) a partir das fontes oficiais. Manutenção, fora do app.

Uso (ver LEIA-ME.md):
  python3 -I gerar_catalogo.py --anexo-b ANEXO_B.xlsx --banco-receita calculadora.db --versao-receita "1.7.2 (39363aa, V0073)"

Lê só a biblioteca padrão do Python (o xlsx é um zip de XML). Escreve, nesta pasta:
  servicos-nacionais.json, nbs.json e item-nbs.json
"""
import argparse
import datetime
import hashlib
import json
import os
import re
import sqlite3
import zipfile


def ler_planilhas(caminho):
    z = zipfile.ZipFile(caminho)
    textos = []
    if "xl/sharedStrings.xml" in z.namelist():
        x = z.read("xl/sharedStrings.xml").decode()
        textos = [re.sub(r"<[^>]+>", "", m) for m in re.findall(r"<si>(.*?)</si>", x, re.S)]
    nomes = re.findall(r'<sheet name="([^"]+)"', z.read("xl/workbook.xml").decode())
    planilhas = {}
    for i, nome in enumerate(nomes, start=1):
        arquivo = f"xl/worksheets/sheet{i}.xml"
        if arquivo not in z.namelist():
            continue
        linhas = []
        for linha in re.findall(r"<row[^>]*>(.*?)</row>", z.read(arquivo).decode(), re.S):
            celulas = {}
            for c in re.finditer(r'<c r="([A-Z]+)\d+"([^>]*?)(?:/>|>(.*?)</c>)', linha, re.S):
                coluna, atributos, miolo = c.group(1), c.group(2), c.group(3) or ""
                v = re.search(r"<v>(.*?)</v>", miolo, re.S) or re.search(r"<t[^>]*>(.*?)</t>", miolo, re.S)
                if v:
                    valor = v.group(1)
                    celulas[coluna] = textos[int(valor)] if 't="s"' in atributos else valor
            linhas.append(celulas)
        planilhas[nome] = linhas
    return planilhas


def texto_xml(valor):
    """Desfaz as entidades do XML do xlsx (&amp; etc.) e espaços repetidos."""
    for de, para in (("&lt;", "<"), ("&gt;", ">"), ("&quot;", '"'), ("&apos;", "'"), ("&amp;", "&")):
        valor = valor.replace(de, para)
    return " ".join(valor.split())


def sha256(caminho):
    with open(caminho, "rb") as f:
        return hashlib.sha256(f.read()).hexdigest()


def item_lc116(codigo_receita):
    """'1.04' -> '01.04' (formato da atividade)."""
    item, subitem = codigo_receita.split(".")
    return f"{int(item):02d}.{subitem}"


def main():
    args = argparse.ArgumentParser()
    args.add_argument("--anexo-b", required=True)
    args.add_argument("--banco-receita", required=True)
    args.add_argument("--versao-receita", required=True)
    args.add_argument("--data", default=datetime.date.today().isoformat(), help="Data de vigência dos pares item x NBS")
    a = args.parse_args()

    planilhas = ler_planilhas(a.anexo_b)
    fonte_anexo = {"arquivo": os.path.basename(a.anexo_b), "sha256": sha256(a.anexo_b)}

    servicos = []
    for linha in planilhas["LISTA.SERV.NAC."][1:]:
        if not linha.get("A"):
            continue  # Linha de item ou subitem sem desdobro: não é código de tributação.
        codigo = linha["A"].zfill(6)
        servicos.append({"codigo": codigo, "item": f"{codigo[:2]}.{codigo[2:4]}", "descricao": texto_xml(linha["E"])})

    nbs = []
    for linha in planilhas["LISTA.NBS_v2.0"][1:]:
        digitos = re.sub(r"\D", "", linha.get("A", ""))
        # Só o nível que vai na DPS (TSCodNBS, 9 dígitos); a planilha tem uma linha-sentinela sem descrição.
        if len(digitos) == 9 and linha.get("B"):
            nbs.append({"codigo": digitos, "descricao": texto_xml(linha["B"])})
    codigos_nbs = {n["codigo"] for n in nbs}

    banco = sqlite3.connect(f"file:{a.banco_receita}?mode=ro", uri=True)
    pares = banco.execute(
        """SELECT DISTINCT CNIL_LSLC_CD, CNIL_NBS_CD FROM CLASSIF_NBS_INDOP_LC
           WHERE CNIL_INICIO_VIGENCIA <= ? AND (CNIL_FIM_VIGENCIA IS NULL OR CNIL_FIM_VIGENCIA >= ?)
           ORDER BY 1, 2""",
        (a.data, a.data),
    ).fetchall()
    item_nbs, fora_do_anexo = {}, set()
    for item, codigo in pares:
        if codigo not in codigos_nbs:
            fora_do_anexo.add(codigo)
            continue
        item_nbs.setdefault(item_lc116(item), []).append(codigo)

    pasta = os.path.dirname(os.path.abspath(__file__))
    comum = {"gerado_em": datetime.date.today().isoformat()}

    def gravar(nome, fonte, dados):
        with open(os.path.join(pasta, nome), "w", encoding="utf-8") as f:
            json.dump({**comum, "fonte": fonte, "dados": dados}, f, ensure_ascii=False, indent=1)
            f.write("\n")

    gravar("servicos-nacionais.json", fonte_anexo, servicos)
    gravar("nbs.json", fonte_anexo, nbs)
    gravar("item-nbs.json", {"repositorio": "ReceitaFederal/calculadora-rtc-regime-regular", "versao": a.versao_receita, "tabela": "CLASSIF_NBS_INDOP_LC", "vigencia_em": a.data}, item_nbs)

    print(f"servicos: {len(servicos)} · nbs: {len(nbs)} · itens com NBS: {len(item_nbs)} · pares: {sum(map(len, item_nbs.values()))}")
    if fora_do_anexo:
        print(f"NBS da Receita ausentes no Anexo B (ignorados): {len(fora_do_anexo)}: {sorted(fora_do_anexo)[:10]}")


if __name__ == "__main__":
    main()
