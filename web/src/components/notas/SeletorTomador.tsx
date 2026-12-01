import { Building2, User, UserX } from "lucide-react";

import { CampoErro } from "@/components/shared/CampoErro";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { cn } from "@/lib/utils";
import { formatarCnpj, formatarCpf, formatarDocumento, limparCnpj } from "@/lib/validations";
import type { TomadorRecente } from "@/types";

export type TipoTomadorTela = "cnpj" | "cpf" | "nenhum";

export interface TomadorTela {
  tipo: TipoTomadorTela;
  documento: string;
  nome: string;
  email: string;
}

interface Props {
  valor: TomadorTela;
  onChange: (valor: TomadorTela) => void;
  recentes: TomadorRecente[];
  onEscolherRecente: (tomador: TomadorRecente) => void;
  erros: Partial<Record<"documento" | "nome" | "email", string>>;
  consultaCnpj?: "buscando" | "indisponivel";
}

const TIPOS: { valor: TipoTomadorTela; rotulo: string; icone: typeof Building2 }[] = [
  { valor: "cnpj", rotulo: "Empresa (CNPJ)", icone: Building2 },
  { valor: "cpf", rotulo: "Pessoa (CPF)", icone: User },
  { valor: "nenhum", rotulo: "Sem tomador", icone: UserX },
];

/** Para quem é a nota: atalhos dos tomadores recentes, tipo e documento (M4). */
export function SeletorTomador({ valor, onChange, recentes, onEscolherRecente, erros, consultaCnpj }: Props) {
  const mudar = (parcial: Partial<TomadorTela>) => onChange({ ...valor, ...parcial });
  const mascara = valor.tipo === "cpf" ? formatarCpf : formatarCnpj;

  return (
    <fieldset className="space-y-4">
      <legend className="rotulo-secao mb-3">Para quem</legend>

      {recentes.length > 0 && (
        <div>
          <p className="mb-2 text-[13px] text-muted-foreground">Emitir de novo para</p>
          {/* A borda direita esmaece: sinal de que a lista continua ao rolar. */}
          <ul className="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 [mask-image:linear-gradient(to_right,#000_88%,transparent)] pr-8" aria-label="Tomadores recentes">
            {recentes.map((t) => {
              const escolhido = limparCnpj(valor.documento) === t.documento;
              return (
                <li key={t.id} className="shrink-0">
                  <button
                    type="button"
                    onClick={() => onEscolherRecente(t)}
                    aria-pressed={escolhido}
                    className={cn(
                      "flex max-w-[220px] flex-col rounded-xl border bg-card px-3 py-2 text-left transition-colors hover:border-primary/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring",
                      escolhido && "border-primary bg-primary/5",
                    )}
                  >
                    <span className="truncate text-[14px] font-medium">{t.nome}</span>
                    <span className="ident truncate text-[12px] text-muted-foreground">{formatarDocumento(t.documento)}</span>
                  </button>
                </li>
              );
            })}
          </ul>
        </div>
      )}

      <div role="radiogroup" aria-label="Tipo de tomador" className="grid grid-cols-3 gap-2">
        {TIPOS.map(({ valor: tipo, rotulo, icone: Icone }) => (
          <button
            key={tipo}
            type="button"
            role="radio"
            aria-checked={valor.tipo === tipo}
            onClick={() => mudar({ tipo, documento: tipo === valor.tipo ? valor.documento : "" })}
            className={cn(
              "flex min-h-[44px] flex-col items-center justify-center gap-1 rounded-xl border px-2 py-2 text-[12.5px] font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring sm:flex-row sm:text-[13.5px]",
              valor.tipo === tipo ? "border-primary bg-primary/5 text-primary" : "bg-card text-muted-foreground hover:text-foreground",
            )}
          >
            <Icone className="h-4 w-4" aria-hidden="true" />
            {rotulo}
          </button>
        ))}
      </div>

      {valor.tipo === "nenhum" ? (
        <p className="text-[13px] text-muted-foreground">A nota sai sem tomador identificado (ex.: consumidor que não quis informar o CPF).</p>
      ) : (
        <div className="grid gap-3 sm:grid-cols-2">
          <div className="space-y-1.5">
            <Label htmlFor="tomador-documento">{valor.tipo === "cpf" ? "CPF" : "CNPJ"}</Label>
            <Input
              id="tomador-documento"
              inputMode={valor.tipo === "cpf" ? "numeric" : "text"}
              autoCapitalize="characters"
              autoComplete="off"
              value={mascara(valor.documento)}
              // CNPJ pode ter letras (A13); CPF só dígitos.
              onChange={(e) => mudar({ documento: valor.tipo === "cpf" ? e.target.value.replace(/\D/g, "") : limparCnpj(e.target.value) })}
              aria-invalid={!!erros.documento}
              aria-describedby={erros.documento ? "erro-tomador-documento" : undefined}
              className="ident h-11"
            />
            <CampoErro id="erro-tomador-documento" mensagem={erros.documento} />
          </div>
          <div className="space-y-1.5">
            <Label htmlFor="tomador-nome">{valor.tipo === "cpf" ? "Nome" : "Razão social"}</Label>
            <Input
              id="tomador-nome"
              value={valor.nome}
              maxLength={300}
              onChange={(e) => mudar({ nome: e.target.value })}
              aria-invalid={!!erros.nome}
              aria-describedby={erros.nome ? "erro-tomador-nome" : undefined}
              className="h-11"
            />
            <CampoErro id="erro-tomador-nome" mensagem={erros.nome} />
            {consultaCnpj && (
              <p role="status" className="text-[12px] text-muted-foreground">
                {consultaCnpj === "buscando" ? "Buscando razão social…" : "Não foi possível consultar o CNPJ. Preencha a razão social manualmente."}
              </p>
            )}
          </div>
          <div className="space-y-1.5 sm:col-span-2">
            <Label htmlFor="tomador-email">
              E-mail para receber a nota <span className="font-normal text-muted-foreground">(opcional)</span>
            </Label>
            <Input
              id="tomador-email"
              type="email"
              inputMode="email"
              value={valor.email}
              maxLength={80}
              onChange={(e) => mudar({ email: e.target.value })}
              aria-invalid={!!erros.email}
              aria-describedby={erros.email ? "erro-tomador-email" : undefined}
              className="h-11"
            />
            <CampoErro id="erro-tomador-email" mensagem={erros.email} />
          </div>
        </div>
      )}
    </fieldset>
  );
}
