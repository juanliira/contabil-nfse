import { Link } from "react-router-dom";
import { ArrowLeft, TriangleAlert } from "lucide-react";

import { Logo } from "@/components/marca/Logo";
import { TEM_DADOS_PENDENTES } from "@/legal/empresa";
import { DATA_VERSAO } from "@/legal/versao";
import { MarkdownSimples } from "@/lib/markdownSimples";

/** Página pública (sem login) de um documento legal. */
export function DocumentoLegal({ titulo, texto, outro }: { titulo: string; texto: string; outro: { rotulo: string; href: string } }) {
  return (
    <div className="min-h-screen bg-background">
      <header className="border-b bg-card">
        <div className="mx-auto flex max-w-3xl items-center justify-between gap-3 px-6 py-4">
          <Link to="/" className="flex items-center gap-2.5 rounded-md font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
            <Logo />
          </Link>
          <Link to={outro.href} className="text-sm font-medium text-primary hover:underline">
            {outro.rotulo}
          </Link>
        </div>
      </header>
      <main className="mx-auto max-w-3xl px-6 py-10">
        <Link to="/login" className="mb-6 inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground">
          <ArrowLeft className="h-4 w-4" aria-hidden="true" />
          Voltar
        </Link>
        <h1 className="text-[28px] font-semibold tracking-tight">{titulo}</h1>
        <p className="num mt-1 text-sm text-muted-foreground">Versão de {DATA_VERSAO}</p>
        {TEM_DADOS_PENDENTES && (
          <p role="status" className="mt-5 flex items-start gap-2 rounded-lg border border-warning/30 bg-warning/10 px-3 py-2.5 text-[13px] text-warning-texto">
            <TriangleAlert className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
            Dados do responsável pendentes: os campos entre colchetes ainda serão preenchidos.
          </p>
        )}
        <div className="mt-6">
          <MarkdownSimples texto={texto} />
        </div>
      </main>
    </div>
  );
}
