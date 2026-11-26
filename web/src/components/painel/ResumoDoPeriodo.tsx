import type { ReactNode } from "react";
import { Sparkles } from "lucide-react";

/** Cartão "seu mês, resumido" (D19): frase montada com os números reais, sem IA. */
export function ResumoDoPeriodo({ titulo, texto, acoes }: { titulo: string; texto: string; acoes: ReactNode }) {
  return (
    <div className="hachura-suave rounded-2xl border bg-card p-5">
      <span className="flex h-9 w-9 items-center justify-center rounded-[10px] border bg-background">
        <Sparkles className="h-[18px] w-[18px]" aria-hidden="true" />
      </span>
      <p className="mt-3.5 text-[17px] font-semibold">{titulo}</p>
      <p className="mt-1.5 text-[13.5px] text-muted-foreground">{texto}</p>
      <div className="mt-4 flex flex-wrap gap-2">{acoes}</div>
    </div>
  );
}
