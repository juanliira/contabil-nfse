import { NOME_PRODUTO } from "@/config/marca";
import { cn } from "@/lib/utils";

/** Selo provisório: o anel duplo do carimbo com o check. Troca junto com o nome (A1). */
export function MarcaSelo({ className }: { className?: string }) {
  return (
    <span className={cn("inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-[9px] bg-primary text-primary-foreground", className)}>
      <svg viewBox="0 0 24 24" className="h-[20px] w-[20px]" fill="none" stroke="currentColor" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
        <circle cx="12" cy="12" r="8.5" strokeWidth="1.6" />
        <circle cx="12" cy="12" r="6" strokeWidth="1" strokeDasharray="1.4 1.6" />
        <path d="m9 12.2 2 2 4-4.2" strokeWidth="2.2" />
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
      <MarcaSelo className={claro ? "bg-white text-[#121A2F]" : undefined} />
      <div className="flex min-w-0 flex-col">
        <span className={cn("font-titulo text-[17px] font-bold leading-none tracking-tight", claro ? "text-white" : "text-foreground")}>{NOME_PRODUTO}</span>
        {subtitulo && <span className={cn("mt-1 truncate text-[12px] leading-none", claro ? "text-white/70" : "text-muted-foreground")}>{subtitulo}</span>}
      </div>
    </div>
  );
}
