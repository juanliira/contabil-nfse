import { forwardRef, useState, type InputHTMLAttributes } from "react";
import { AlertCircle, Eye, EyeOff, type LucideIcon } from "lucide-react";

import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { cn } from "@/lib/utils";

interface CampoProps extends InputHTMLAttributes<HTMLInputElement> {
  id: string;
  rotulo: string;
  erro?: string;
  icone?: LucideIcon;
}

/** Campo das telas de acesso. Tipo `password` ganha o botão de mostrar/esconder. */
export const CampoFormulario = forwardRef<HTMLInputElement, CampoProps>(
  ({ id, rotulo, erro, icone: Icone, type = "text", className, ...props }, ref) => {
    const [mostrar, setMostrar] = useState(false);
    const ehSenha = type === "password";

    return (
      <div className="space-y-1.5">
        <Label htmlFor={id} className="text-[14px] font-medium text-foreground">
          {rotulo}
        </Label>
        <div className="relative">
          {Icone && (
            <Icone className="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground/50" />
          )}
          <Input
            id={id}
            ref={ref}
            type={ehSenha && mostrar ? "text" : type}
            aria-invalid={!!erro}
            aria-describedby={erro ? `${id}-erro` : undefined}
            className={cn("h-11 bg-card text-[15px]", Icone && "pl-10", ehSenha && "pr-11", className)}
            {...props}
          />
          {ehSenha && (
            <button
              type="button"
              onClick={() => setMostrar((m) => !m)}
              aria-label={mostrar ? "Esconder senha" : "Mostrar senha"}
              className="absolute inset-y-0 right-0 flex items-center px-3.5 text-muted-foreground/50 hover:text-muted-foreground"
            >
              {mostrar ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
            </button>
          )}
        </div>
        {erro && (
          <p id={`${id}-erro`} className="text-[11px] font-medium text-destructive">
            {erro}
          </p>
        )}
      </div>
    );
  },
);
CampoFormulario.displayName = "CampoFormulario";

export function AlertaErro({ mensagem }: { mensagem: string }) {
  if (!mensagem) return null;
  return (
    <div role="alert" className="mb-6 flex items-start gap-3 rounded-xl border border-destructive/30 bg-destructive/10 px-4 py-3.5">
      <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-destructive" />
      <p className="text-[13px] leading-snug text-destructive">{mensagem}</p>
    </div>
  );
}

export function AlertaSucesso({ mensagem }: { mensagem: string }) {
  if (!mensagem) return null;
  return (
    <div role="status" className="mb-6 rounded-xl border border-success/30 bg-success/10 px-4 py-3.5 text-[13px] leading-snug text-success-texto">
      {mensagem}
    </div>
  );
}
