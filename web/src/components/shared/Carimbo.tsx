import type { CSSProperties } from "react";

import { cn } from "@/lib/utils";

/** Tinta do carimbo: a cor diz o estado, o texto diz o mesmo em palavras (nunca só cor). */
const TINTAS = {
  ultramar: "text-primary border-primary",
  verde: "text-success-texto border-success-texto",
  ambar: "text-warning-texto border-warning-texto",
} as const;

// Falha de tinta do carimbo de borracha: um ruído fixo, gerado aqui (sem arquivo externo).
const TEXTURA =
  "url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='120' height='60'%3E%3Cfilter id='f'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='2' seed='7'/%3E%3CfeColorMatrix values='0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 -1.3 1.75'/%3E%3C/filter%3E%3Crect width='120' height='60' filter='url(%23f)'/%3E%3C/svg%3E\")";

interface CarimboProps {
  texto: string;
  /** Linha menor embaixo (data, detalhe). */
  detalhe?: string;
  tinta?: keyof typeof TINTAS;
  tamanho?: "pequeno" | "medio" | "grande";
  /** Bate na tela ao aparecer (uma vez). Respeita "reduzir movimento". */
  animado?: boolean;
  /** Em graus; o carimbo nunca sai reto. */
  giro?: number;
  atrasoMs?: number;
  className?: string;
}

/**
 * A assinatura visual do produto: o carimbo do documento fiscal. Usar com
 * parcimônia, só para o estado que importa (nota autorizada, empresa pronta).
 */
export function Carimbo({ texto, detalhe, tinta = "ultramar", tamanho = "medio", animado = false, giro = -7, atrasoMs = 0, className }: CarimboProps) {
  const estilo = {
    "--giro": `${giro}deg`,
    "--atraso": `${atrasoMs}ms`,
    transform: `rotate(${giro}deg)`,
    maskImage: TEXTURA,
    WebkitMaskImage: TEXTURA,
    maskSize: "120px 60px",
    WebkitMaskSize: "120px 60px",
  } as CSSProperties;

  return (
    <span
      style={estilo}
      className={cn(
        "inline-flex select-none flex-col items-center justify-center rounded-[10px] border-[2.5px] font-titulo font-extrabold uppercase leading-none outline outline-[1.5px] outline-offset-[3px]",
        "outline-current",
        TINTAS[tinta],
        tamanho === "pequeno" && "gap-0.5 rounded-md border-2 px-2 py-1 text-[10px] tracking-[0.12em] outline-1 outline-offset-2",
        tamanho === "medio" && "gap-1 px-3.5 py-2 text-[13px] tracking-[0.14em]",
        tamanho === "grande" && "gap-1.5 px-5 py-3 text-[22px] tracking-[0.12em]",
        animado && "animate-carimbar",
        className,
      )}
    >
      <span>{texto}</span>
      {detalhe && <span className="font-mono text-[max(0.62em,10px)] font-medium normal-case tracking-normal">{detalhe}</span>}
    </span>
  );
}
