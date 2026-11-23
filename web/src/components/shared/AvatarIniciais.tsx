import { tomDoNome } from "@/lib/cores";
import { iniciais } from "@/lib/formatos";
import { cn } from "@/lib/utils";

interface Props {
  nome: string;
  tamanho?: "sm" | "md" | "lg";
  className?: string;
}

const TAMANHOS = { sm: "h-7 w-7 text-[11px]", md: "h-9 w-9 text-[13px]", lg: "h-12 w-12 text-base" };

export function AvatarIniciais({ nome, tamanho = "md", className }: Props) {
  return (
    <span
      aria-hidden="true"
      className={cn(
        "inline-flex shrink-0 items-center justify-center rounded-full font-titulo font-bold",
        TAMANHOS[tamanho],
        tomDoNome(nome),
        className,
      )}
    >
      {iniciais(nome)}
    </span>
  );
}
