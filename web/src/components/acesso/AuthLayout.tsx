import type { ReactNode } from "react";
import { Link } from "react-router-dom";
import { CheckCircle2, FileCheck2, Moon, Sun } from "lucide-react";

import { Logo } from "@/components/marca/Logo";
import { useTheme } from "@/hooks/use-theme";

interface AuthLayoutProps {
  titulo: string;
  subtitulo?: string;
  children: ReactNode;
}

const PASSOS_ILUSTRACAO = [
  { titulo: "Tomador", detalhe: "Acme Tecnologia Ltda", icone: CheckCircle2, cor: "text-[#34D399]" },
  { titulo: "Valor", detalhe: "R$ 5.000,00", icone: CheckCircle2, cor: "text-[#34D399]" },
  { titulo: "NFS-e autorizada", detalhe: "PDF e XML enviados", icone: FileCheck2, cor: "text-[#34D399]" },
];

/** Telas públicas: à esquerda, o que o produto faz (ilustração); à direita, o formulário. */
export function AuthLayout({ titulo, subtitulo, children }: AuthLayoutProps) {
  const { theme, toggleTheme } = useTheme();

  return (
    <div className="flex min-h-screen bg-shell">
      <aside className="relative hidden overflow-hidden bg-[#18181B] lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-[50%] lg:self-start">
        <div className="relative z-10 flex w-full flex-col p-10 xl:p-12">
          <Logo claro />

          <div className="mt-auto max-w-lg">
            {/* Ilustração do resultado: uma nota emitida em três passos (dados fictícios). */}
            <div className="animate-surgir mb-10 rounded-xl border border-white/10 bg-white/[0.06] p-5" aria-hidden="true">
              <p className="text-[12px] font-medium uppercase tracking-wider text-white/70">Nova nota fiscal</p>
              <ul className="mt-4 space-y-2.5">
                {PASSOS_ILUSTRACAO.map((e) => (
                  <li key={e.titulo} className="flex items-center gap-3 rounded-lg bg-white/[0.04] px-3 py-2.5">
                    <e.icone className={`h-4 w-4 shrink-0 ${e.cor}`} />
                    <span className="flex-1 text-[14px] text-white">{e.titulo}</span>
                    <span className="text-[12px] text-white/70">{e.detalhe}</span>
                  </li>
                ))}
              </ul>
            </div>

            <h2 className="text-[32px] font-semibold leading-[1.15] tracking-tight text-white xl:text-[36px]">
              Sua nota fiscal em segundos.
              <span className="text-[#7DD3FC]"> O resto, seu contador cuida.</span>
            </h2>
            <p className="mt-3 max-w-md text-[15px] leading-relaxed text-white/70">
              O escritório configura sua empresa uma vez. Você informa tomador, valor e descrição, e a NFS-e sai pelo padrão nacional.
            </p>
          </div>
        </div>
      </aside>

      <main className="flex w-full flex-col lg:w-[50%]">
        <div className="flex items-center justify-between px-6 pb-2 pt-5 lg:px-14">
          <Logo className="lg:hidden" />
          <div className="hidden lg:block" />
          <button
            type="button"
            onClick={toggleTheme}
            aria-label={theme === "dark" ? "Usar tema claro" : "Usar tema escuro"}
            className="flex h-9 w-9 items-center justify-center rounded-lg border bg-card text-muted-foreground hover:text-foreground"
          >
            {theme === "dark" ? <Sun className="h-4 w-4" /> : <Moon className="h-4 w-4" />}
          </button>
        </div>
        <div className="flex flex-1 items-center justify-center px-6 py-10 md:px-14">
          <div className="w-full max-w-[400px]">
            <div className="mb-8">
              <h1 className="text-[26px] font-semibold leading-tight tracking-tight">{titulo}</h1>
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
