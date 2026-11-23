import { NOME_PRODUTO } from "@/config/marca";
import { cn } from "@/lib/utils";

/** Selo provisório (documento com check) até o produto ter nome e identidade. */
export function MarcaSelo({ className }: { className?: string }) {
  return (
    <span className={cn("inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-primary text-primary-foreground", className)}>
      <svg viewBox="0 0 24 24" className="h-[18px] w-[18px]" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
        <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8Z" />
        <path d="M14 3v5h5" />
        <path d="m9 14 2 2 4-4" />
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
      <MarcaSelo className={claro ? "bg-white/15 text-white" : undefined} />
      <div className="flex min-w-0 flex-col">
        <span className={cn("text-[15px] font-semibold leading-none tracking-tight", claro ? "text-white" : "text-foreground")}>{NOME_PRODUTO}</span>
        {subtitulo && (
          <span className={cn("mt-1 truncate text-[12px] leading-none", claro ? "text-white/70" : "text-muted-foreground")}>{subtitulo}</span>
        )}
      </div>
    </div>
  );
}
