import type { ReactNode } from "react";
import { Link } from "react-router-dom";
import { Check, Moon, Sun } from "lucide-react";

import { NotaAoVivo } from "@/components/acesso/NotaAoVivo";
import { Logo } from "@/components/marca/Logo";
import { useTheme } from "@/hooks/use-theme";

interface AuthLayoutProps {
  titulo: string;
  subtitulo?: string;
  children: ReactNode;
}

const SINAIS_DE_CONFIANCA = ["Padrão nacional da NFS-e", "Certificado A1 guardado cifrado", "Verificação em duas etapas"];

/**
 * Telas públicas: à esquerda (desktop), a nota que se emite ao vivo e os sinais de
 * confiança, só fatos do produto; à direita, o formulário. O painel é sempre escuro.
 */
export function AuthLayout({ titulo, subtitulo, children }: AuthLayoutProps) {
  const { theme, toggleTheme } = useTheme();

  return (
    <div className="flex min-h-dvh bg-background">
      <aside className="hachura relative hidden overflow-hidden bg-[#0A0A0B] text-[#EDEDEF] [--hachura:0_0%_100%_/_0.045] lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-[52%] lg:self-start">
        <div aria-hidden="true" className="pointer-events-none absolute left-1/2 top-[46%] h-[420px] w-[620px] -translate-x-1/2 -translate-y-1/2 bg-[radial-gradient(ellipse_at_center,rgba(59,130,246,0.16),transparent_65%)]" />
        <div className="relative z-10 flex w-full flex-col justify-between gap-8 p-10 xl:p-14">
          <Logo claro />

          <NotaAoVivo />

          <div className="max-w-[520px]">
            <h2 className="text-[34px] font-semibold leading-[1.05] tracking-[-0.03em] xl:text-[40px]">Sua nota fiscal em segundos.</h2>
            <p className="mt-3 text-[15px] leading-relaxed text-[#A1A1AA]">
              O escritório configura a empresa uma vez. Você informa tomador, valor e descrição, e a NFS-e sai pelo padrão nacional.
            </p>
            <ul className="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-[13px] text-[#D4D4D8]">
              {SINAIS_DE_CONFIANCA.map((sinal) => (
                <li key={sinal} className="flex items-center gap-1.5">
                  <Check className="h-4 w-4 text-[#4ADE80]" aria-hidden="true" />
                  {sinal}
                </li>
              ))}
            </ul>
          </div>
        </div>
      </aside>

      <main className="flex min-w-0 flex-1 flex-col lg:w-[48%]">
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
              <h1 className="text-[28px] font-semibold leading-tight tracking-[-0.02em]">{titulo}</h1>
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
