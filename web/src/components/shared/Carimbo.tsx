import { cn } from "@/lib/utils";

/** Cor do selo: a cor diz o estado, o texto diz o mesmo em palavras (nunca só cor). */
const TINTAS = {
  ultramar: { fundo: "bg-destaque/15 text-destaque-texto", ponto: "bg-destaque" },
  verde: { fundo: "bg-success/15 text-success-texto", ponto: "bg-success" },
  ambar: { fundo: "bg-warning/15 text-warning-texto", ponto: "bg-warning" },
} as const;

interface CarimboProps {
  texto: string;
  /** Linha menor embaixo (data, detalhe). */
  detalhe?: string;
  tinta?: keyof typeof TINTAS;
  tamanho?: "pequeno" | "medio" | "grande";
  /** Aparece com um leve movimento (uma vez). Respeita "reduzir movimento". */
  animado?: boolean;
  /** Mantido por compatibilidade: o selo da D19 não gira. */
  giro?: number;
  atrasoMs?: number;
  className?: string;
}

/**
 * Selo do estado que importa (nota autorizada, empresa pronta), no visual da D19:
 * pílula tingida com o ponto colorido, sem o carimbo inclinado da identidade antiga.
 */
export function Carimbo({ texto, detalhe, tinta = "ultramar", tamanho = "medio", animado = false, atrasoMs = 0, className }: CarimboProps) {
  const cor = TINTAS[tinta];

  return (
    <span
      style={{ animationDelay: `${atrasoMs}ms` }}
      className={cn(
        "inline-flex select-none items-center rounded-2xl font-semibold leading-tight",
        cor.fundo,
        tamanho === "pequeno" && "gap-1.5 px-2.5 py-1 text-[12px]",
        tamanho === "medio" && "gap-2 px-3.5 py-2 text-[14px]",
        tamanho === "grande" && "gap-2.5 px-4 py-2.5 text-[17px]",
        animado && "animate-surgir",
        className,
      )}
    >
      <span aria-hidden="true" className={cn("shrink-0 rounded-full", cor.ponto, tamanho === "grande" ? "h-2.5 w-2.5" : "h-2 w-2")} />
      <span className="flex flex-col">
        <span>{texto}</span>
        {detalhe && <span className="text-[max(0.72em,11px)] font-normal opacity-90">{detalhe}</span>}
      </span>
    </span>
  );
}
