import { NOME_PRODUTO } from "@/config/marca";
import { cn } from "@/lib/utils";

/** Selo provisório (D19): quadrado azul com o check. Troca junto com o nome (A1). */
export function MarcaSelo({ className }: { className?: string }) {
  return (
    <span className={cn("inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-[11px] bg-destaque text-white", className)}>
      <svg viewBox="0 0 24 24" className="h-[20px] w-[20px]" fill="none" stroke="currentColor" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
        <circle cx="12" cy="12" r="8" strokeWidth="2" />
        <path d="m8.5 12.2 2.4 2.4 4.6-5" strokeWidth="2.2" />
      </svg>
    </span>
  );
}

interface LogoProps {
  className?: string;
  subtitulo?: string;
  claro?: boolean;
}

export function Logo({ className, subtitulo, claro = false }: LogoProps) {
  return (
    <div className={cn("flex items-center gap-2.5", className)}>
      <MarcaSelo />
      <div className="flex min-w-0 flex-col">
        <span className={cn("text-[17px] font-semibold leading-none tracking-tight", claro ? "text-white" : "text-foreground")}>{NOME_PRODUTO}</span>
        {subtitulo && <span className={cn("mt-1 truncate text-[12px] leading-none", claro ? "text-white/70" : "text-muted-foreground")}>{subtitulo}</span>}
      </div>
    </div>
  );
}
