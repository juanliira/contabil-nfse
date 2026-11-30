import type { ReactNode } from "react";
import { Link } from "react-router-dom";
import { Moon, Sun } from "lucide-react";

import { Logo } from "@/components/marca/Logo";
import { RecursosDoPortal } from "@/components/acesso/RecursosDoPortal";
import { Carimbo } from "@/components/shared/Carimbo";
import { useTheme } from "@/hooks/use-theme";
import { cn } from "@/lib/utils";

interface AuthLayoutProps {
  titulo: string;
  subtitulo?: string;
  apresentarRecursos?: boolean;
  children: ReactNode;
}

/** Chave de acesso de exemplo em blocos de 4, como sai impressa no documento. */
const CHAVE_EXEMPLO = "3550 3082 0000 0000 0001 0000 0000 0000 0420 0000 0000 0000 0000 9";

/**
 * NFS-e de exemplo (dados fictícios, sem relação com cliente real) no visual da
 * D19: cartão escuro com o banner pastel e o selo de autorizada. É a promessa do
 * produto em uma imagem.
 */
function NotaDeExemplo() {
  return (
    <div aria-hidden="true" className="relative mx-auto w-full max-w-[440px] overflow-hidden rounded-2xl border border-white/10 bg-[#161618] text-[#EDEDEF] shadow-[0_30px_60px_-24px_rgba(0,0,0,0.7)]">
      <div className="h-20 bg-[linear-gradient(115deg,#F5D0FE_0%,#C7D2FE_32%,#A5F3FC_55%,#FBCFE8_78%,#FDE68A_100%)]" />
      <div className="px-6 pb-5 pt-4">
        <div className="flex items-start justify-between gap-4">
          <div>
            <p className="text-[12px] text-[#A1A1AA]">Nota Fiscal de Serviço eletrônica</p>
            <p className="mt-0.5 text-[17px] font-semibold">Nº 000042 · Competência 11/2026</p>
          </div>
          <Carimbo texto="Autorizada" detalhe="Sefin Nacional" tinta="verde" tamanho="pequeno" animado atrasoMs={300} />
        </div>
        <dl className="mt-4 grid grid-cols-2 gap-2.5 text-[12.5px]">
          <div className="rounded-xl border border-white/10 p-3">
            <dt className="text-[#A1A1AA]">Prestador</dt>
            <dd className="mt-0.5 truncate font-medium">Estúdio Exemplo Ltda</dd>
          </div>
          <div className="rounded-xl border border-white/10 p-3">
            <dt className="text-[#A1A1AA]">Tomador</dt>
            <dd className="mt-0.5 truncate font-medium">Cliente Exemplo S.A.</dd>
          </div>
        </dl>
        <p className="mt-3 text-[12.5px] text-[#A1A1AA]">01.04.01 · Desenvolvimento de software, referente a novembro/2026</p>
        <div className="mt-4 flex items-end justify-between border-t border-white/10 pt-4">
          <div>
            <p className="text-[12px] text-[#A1A1AA]">Valor do serviço</p>
            <p className="num text-[26px] font-semibold leading-none tracking-tight">R$ 5.000,00</p>
          </div>
          <p className="num max-w-[170px] text-right text-[10.5px] leading-relaxed text-[#8E8E97]">{CHAVE_EXEMPLO}</p>
        </div>
      </div>
    </div>
  );
}

/** Telas públicas: à esquerda, a nota carimbada; à direita, o formulário. */
export function AuthLayout({ titulo, subtitulo, apresentarRecursos = false, children }: AuthLayoutProps) {
  const { theme, toggleTheme } = useTheme();

  return (
    <div className="flex min-h-dvh bg-background">
      {apresentarRecursos ? <RecursosDoPortal /> : (
        <aside className="hachura relative hidden overflow-hidden bg-[#0A0A0B] [--hachura:0_0%_100%_/_0.05] lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-[52%] lg:self-start">
          <div className="relative z-10 flex w-full flex-col p-10 xl:p-14">
            <Logo claro />

            <div className="my-auto py-10">
              <NotaDeExemplo />
            </div>

            <div className="max-w-md">
              <h2 className="text-[34px] font-semibold leading-[1.05] tracking-[-0.03em] text-white xl:text-[40px]">
                Sua nota fiscal em segundos.
              </h2>
              <p className="mt-3 text-[15px] leading-relaxed text-white/70">
                O escritório configura a empresa uma vez. Você informa tomador, valor e descrição, e a NFS-e sai pelo padrão nacional.
              </p>
            </div>
          </div>
        </aside>
      )}

      <main className={cn("flex min-w-0 flex-1 flex-col", !apresentarRecursos && "lg:w-[48%]")}>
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
          <div className={cn("w-full max-w-[400px]", apresentarRecursos && "lg:max-w-[380px]")}>
            <div className="mb-8">
              <h1 className={cn("text-[28px] font-semibold leading-tight tracking-[-0.02em]", apresentarRecursos && "sm:text-4xl sm:tracking-[-0.045em]")}>{titulo}</h1>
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
