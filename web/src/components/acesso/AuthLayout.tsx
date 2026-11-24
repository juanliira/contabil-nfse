import type { ReactNode } from "react";
import { Link } from "react-router-dom";
import { Moon, Sun } from "lucide-react";

import { Logo } from "@/components/marca/Logo";
import { Carimbo } from "@/components/shared/Carimbo";
import { useTheme } from "@/hooks/use-theme";

interface AuthLayoutProps {
  titulo: string;
  subtitulo?: string;
  children: ReactNode;
}

/** Chave de acesso de exemplo em blocos de 4, como sai impressa no documento. */
const CHAVE_EXEMPLO = "3550 3082 0000 0000 0001 0000 0000 0000 0420 0000 0000 0000 0000 9";

/**
 * NFS-e de exemplo (dados fictícios, sem relação com cliente real) que recebe o
 * carimbo ao abrir a tela: é a promessa do produto em uma imagem.
 */
function NotaDeExemplo() {
  return (
    <div aria-hidden="true" className="relative mx-auto w-full max-w-[440px] -rotate-[1.5deg] rounded-[6px] bg-white text-[#121A2F] shadow-[0_30px_60px_-20px_rgba(0,0,0,0.55)]">
      <div className="border-b border-dashed border-[#121A2F]/20 px-6 pb-4 pt-5">
        <p className="font-mono text-[10px] uppercase tracking-[0.14em] text-[#121A2F]/75">Documento auxiliar da NFS-e</p>
        <p className="mt-1 font-titulo text-[17px] font-bold leading-tight">Nota Fiscal de Serviço eletrônica</p>
        <div className="mt-2 flex gap-6 font-mono text-[11px] text-[#121A2F]/70">
          <span>Nº 000042</span>
          <span>Competência 11/2026</span>
        </div>
      </div>

      <dl className="space-y-3 px-6 py-4 text-[12px]">
        <div>
          <dt className="font-mono text-[10px] uppercase tracking-[0.12em] text-[#121A2F]/75">Prestador</dt>
          <dd className="font-medium">Estúdio Exemplo Ltda · 00.000.000/0001-00</dd>
        </div>
        <div>
          <dt className="font-mono text-[10px] uppercase tracking-[0.12em] text-[#121A2F]/75">Tomador</dt>
          <dd className="font-medium">Cliente Exemplo S.A. · 11.111.111/0001-11</dd>
        </div>
        <div>
          <dt className="font-mono text-[10px] uppercase tracking-[0.12em] text-[#121A2F]/75">Serviço</dt>
          <dd>01.04.01 · Desenvolvimento de software, referente a novembro/2026</dd>
        </div>
      </dl>

      <div className="flex items-end justify-between border-t border-dashed border-[#121A2F]/20 px-6 py-4">
        <div>
          <p className="font-mono text-[10px] uppercase tracking-[0.12em] text-[#121A2F]/75">Valor do serviço</p>
          <p className="num font-titulo text-[26px] font-bold leading-none tracking-tight">R$ 5.000,00</p>
        </div>
        <Carimbo texto="Autorizada" detalhe="Sefin Nacional" tamanho="medio" giro={-9} animado atrasoMs={450} className="border-[#3226D9] text-[#3226D9]" />
      </div>

      <div className="rounded-b-[6px] bg-[#F3F4F7] px-6 py-3">
        <p className="font-mono text-[10px] uppercase tracking-[0.12em] text-[#121A2F]/75">Chave de acesso</p>
        <p className="num mt-0.5 font-mono text-[10.5px] leading-relaxed text-[#121A2F]/80">{CHAVE_EXEMPLO}</p>
      </div>
    </div>
  );
}

/** Telas públicas: à esquerda, a nota carimbada; à direita, o formulário. */
export function AuthLayout({ titulo, subtitulo, children }: AuthLayoutProps) {
  const { theme, toggleTheme } = useTheme();

  return (
    <div className="flex min-h-screen bg-background">
      <aside className="relative hidden overflow-hidden bg-[#121A2F] lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-[52%] lg:self-start">
        {/* Pautado discreto: a mesa onde a nota está. */}
        <div
          aria-hidden="true"
          className="absolute inset-0 opacity-[0.07]"
          style={{ backgroundImage: "linear-gradient(to bottom, #fff 1px, transparent 1px)", backgroundSize: "100% 28px" }}
        />
        <div className="relative z-10 flex w-full flex-col p-10 xl:p-14">
          <Logo claro />

          <div className="my-auto py-10">
            <NotaDeExemplo />
          </div>

          <div className="max-w-md">
            <h2 className="font-titulo text-[34px] font-bold leading-[1.05] tracking-[-0.03em] text-white xl:text-[40px]">
              Sua nota fiscal em segundos.
            </h2>
            <p className="mt-3 text-[15px] leading-relaxed text-white/70">
              O escritório configura a empresa uma vez. Você informa tomador, valor e descrição, e a NFS-e sai pelo padrão nacional.
            </p>
          </div>
        </div>
      </aside>

      <main className="flex w-full flex-col lg:w-[48%]">
        <div className="flex items-center justify-between px-6 pb-2 pt-5 lg:px-14">
          <Logo className="lg:hidden" />
          <div className="hidden lg:block" />
          <button
            type="button"
            onClick={toggleTheme}
            aria-label={theme === "dark" ? "Usar tema claro" : "Usar tema escuro"}
            className="flex h-9 w-9 items-center justify-center rounded-lg border bg-card text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring"
          >
            {theme === "dark" ? <Sun className="h-4 w-4" /> : <Moon className="h-4 w-4" />}
          </button>
        </div>
        <div className="flex flex-1 items-center justify-center px-6 py-10 md:px-14">
          <div className="w-full max-w-[400px]">
            <div className="mb-8">
              <h1 className="font-titulo text-[30px] font-bold leading-tight tracking-[-0.03em]">{titulo}</h1>
              {subtitulo && <p className="mt-2 text-[15px] text-muted-foreground">{subtitulo}</p>}
            </div>
            {children}
          </div>
        </div>
        <footer className="flex justify-center gap-4 px-6 pb-6 text-[12px] text-muted-foreground lg:px-14">
          <Link to="/termos" className="hover:text-foreground hover:underline">
            Termos de Uso
          </Link>
          <Link to="/privacidade" className="hover:text-foreground hover:underline">
            Política de Privacidade
          </Link>
        </footer>
      </main>
    </div>
  );
}
