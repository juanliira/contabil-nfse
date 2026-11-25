import { cn } from "@/lib/utils";

/**
 * Valor em reais em destaque: "R$" e centavos menores, os reais grandes e
 * tabulares. Recebe string decimal da API ("120000.50"), nunca float.
 */
export function Valor({ decimal, className }: { decimal: string; className?: string }) {
  const negativo = decimal.startsWith("-");
  const [inteiro, centavos = "00"] = decimal.replace("-", "").split(".");
  const reais = inteiro.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
  const texto = `${negativo ? "-" : ""}R$ ${reais},${centavos.padEnd(2, "0").slice(0, 2)}`;

  return (
    <span className={cn("num inline-flex items-start font-titulo font-bold leading-none tracking-[-0.02em]", className)}>
      {/* Leitor de tela ouve o valor inteiro; as partes visuais ficam escondidas dele. */}
      <span className="sr-only">{texto}</span>
      <span aria-hidden="true" className="mr-1 mt-[0.18em] text-[0.42em] font-semibold text-muted-foreground">
        R$
      </span>
      <span aria-hidden="true">
        {negativo && "-"}
        {reais}
      </span>
      <span aria-hidden="true" className="mt-[0.12em] text-[0.48em]">
        ,{centavos.padEnd(2, "0").slice(0, 2)}
      </span>
    </span>
  );
}
