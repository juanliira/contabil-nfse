import { cn } from "@/lib/utils";

/**
 * Valor em reais (D19): número corrido e tabular, com "R$" menor e mais claro.
 * Recebe string decimal da API ("120000.50"), nunca float.
 */
export function Valor({ decimal, className }: { decimal: string; className?: string }) {
  const negativo = decimal.startsWith("-");
  const [inteiro, centavos = "00"] = decimal.replace("-", "").split(".");
  const reais = inteiro.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
  const numero = `${negativo ? "-" : ""}${reais},${centavos.padEnd(2, "0").slice(0, 2)}`;

  return (
    <span className={cn("num inline-flex items-baseline gap-1 whitespace-nowrap font-semibold leading-none tracking-[-0.01em]", className)}>
      <span className="text-[0.8em] font-medium text-muted-foreground">R$</span>
      <span>{numero}</span>
    </span>
  );
}
