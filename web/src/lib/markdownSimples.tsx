import { Fragment, type ReactNode } from "react";
import { Link } from "react-router-dom";

import { EMPRESA } from "@/legal/empresa";

/**
 * Renderizador mínimo para os textos legais (src/legal/*.md): títulos `##`/`###`,
 * parágrafos, listas `-` e `1.`, **negrito** e [links](url). Monta elementos React
 * (nunca HTML cru) e só aceita links internos, mailto e https.
 */

function trocarEmpresa(texto: string): string {
  return texto.replace(/\{\{empresa\.(\w+)\}\}/g, (_, chave: string) => (EMPRESA as Record<string, string>)[chave] ?? "");
}

function linkSeguro(href: string, texto: string, chave: string, somenteInternos = false): ReactNode {
  const classe = "font-medium text-primary underline-offset-2 hover:underline";
  // "//site" e "/\\site" parecem internos mas levam para fora (open redirect no React Router 6).
  if (href.startsWith("/") && !/^\/[\\/]/.test(href)) return <Link key={chave} to={href} className={classe}>{texto}</Link>;
  // Texto vindo da IA: só links internos (o servidor já barra, aqui é a segunda barreira).
  if (somenteInternos) return <Fragment key={chave}>{texto}</Fragment>;
  if (href.startsWith("mailto:")) return <a key={chave} href={href} className={classe}>{texto}</a>;
  if (href.startsWith("https://")) return <a key={chave} href={href} target="_blank" rel="noopener noreferrer" className={classe}>{texto}</a>;
  return <Fragment key={chave}>{texto}</Fragment>;
}

function inline(texto: string, prefixo: string, somenteInternos = false): ReactNode[] {
  return texto.split(/(\*\*[^*]+\*\*|\[[^\]]+\]\([^)]+\))/g).filter(Boolean).map((parte, i) => {
    const chave = `${prefixo}-${i}`;
    const negrito = /^\*\*([^*]+)\*\*$/.exec(parte);
    // O assistente às vezes põe o link dentro do negrito: **[Entregas](/entregas)**.
    if (negrito) return <strong key={chave} className="font-semibold text-foreground">{inline(negrito[1], chave, somenteInternos)}</strong>;
    const link = /^\[([^\]]+)\]\(([^)]+)\)$/.exec(parte);
    if (link) return linkSeguro(link[2], link[1], chave, somenteInternos);
    return <Fragment key={chave}>{parte}</Fragment>;
  });
}

export function MarkdownSimples({ texto, somenteInternos = false }: { texto: string; somenteInternos?: boolean }) {
  const linhas = trocarEmpresa(texto).split("\n");
  const blocos: ReactNode[] = [];
  let paragrafo: string[] = [];
  let lista: { ordenada: boolean; itens: string[] } | null = null;

  const fecharParagrafo = () => {
    if (paragrafo.length === 0) return;
    const n = blocos.length;
    blocos.push(<p key={`p${n}`} className="leading-relaxed text-muted-foreground-strong">{inline(paragrafo.join(" "), `p${n}`, somenteInternos)}</p>);
    paragrafo = [];
  };
  const fecharLista = () => {
    if (!lista) return;
    const n = blocos.length;
    const Tag = lista.ordenada ? "ol" : "ul";
    blocos.push(
      <Tag key={`l${n}`} className={`space-y-1.5 pl-5 text-muted-foreground-strong ${lista.ordenada ? "list-decimal" : "list-disc"}`}>
        {lista.itens.map((item, i) => <li key={i} className="leading-relaxed">{inline(item, `l${n}-${i}`, somenteInternos)}</li>)}
      </Tag>,
    );
    lista = null;
  };

  for (const linha of linhas) {
    const l = linha.trim();
    if (l === "") { fecharParagrafo(); fecharLista(); continue; }
    if (l.startsWith("### ")) { fecharParagrafo(); fecharLista(); blocos.push(<h3 key={`h${blocos.length}`} className="pt-2 text-[16px] font-semibold">{l.slice(4)}</h3>); continue; }
    if (l.startsWith("## ")) { fecharParagrafo(); fecharLista(); blocos.push(<h2 key={`h${blocos.length}`} className="pt-4 text-[19px] font-semibold tracking-tight">{l.slice(3)}</h2>); continue; }
    const item = /^(?:-|\d+\.)\s+(.*)$/.exec(l);
    if (item) {
      fecharParagrafo();
      const ordenada = /^\d+\./.test(l);
      if (lista && lista.ordenada !== ordenada) fecharLista();
      lista ??= { ordenada, itens: [] };
      lista.itens.push(item[1]);
      continue;
    }
    fecharLista();
    paragrafo.push(l);
  }
  fecharParagrafo();
  fecharLista();

  return <div className="space-y-3 text-[15px]">{blocos}</div>;
}
