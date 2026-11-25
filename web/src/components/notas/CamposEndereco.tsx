import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import type { EnderecoTela } from "@/lib/pedidoNota";

interface Props {
  prefixo: string;
  valor: EnderecoTela;
  onChange: (valor: EnderecoTela) => void;
  /** Município fixo (ex.: obra no município da empresa): esconde o campo do código IBGE. */
  municipioFixo?: string;
}

/** Endereço no formato da DPS (CEP, rua, número, bairro, complemento e código IBGE). */
export function CamposEndereco({ prefixo, valor, onChange, municipioFixo }: Props) {
  const mudar = (campo: keyof EnderecoTela, texto: string) => onChange({ ...valor, [campo]: texto, ...(municipioFixo ? { municipioIbge: municipioFixo } : {}) });

  return (
    <div className="grid gap-3 sm:grid-cols-6">
      <div className="space-y-1.5 sm:col-span-2">
        <Label htmlFor={`${prefixo}-cep`}>CEP</Label>
        <Input id={`${prefixo}-cep`} inputMode="numeric" maxLength={9} value={valor.cep} onChange={(e) => mudar("cep", e.target.value)} className="ident" />
      </div>
      <div className="space-y-1.5 sm:col-span-4">
        <Label htmlFor={`${prefixo}-logradouro`}>Rua</Label>
        <Input id={`${prefixo}-logradouro`} maxLength={255} value={valor.logradouro} onChange={(e) => mudar("logradouro", e.target.value)} />
      </div>
      <div className="space-y-1.5 sm:col-span-2">
        <Label htmlFor={`${prefixo}-numero`}>Número</Label>
        <Input id={`${prefixo}-numero`} maxLength={60} value={valor.numero} onChange={(e) => mudar("numero", e.target.value)} />
      </div>
      <div className="space-y-1.5 sm:col-span-2">
        <Label htmlFor={`${prefixo}-bairro`}>Bairro</Label>
        <Input id={`${prefixo}-bairro`} maxLength={60} value={valor.bairro} onChange={(e) => mudar("bairro", e.target.value)} />
      </div>
      <div className="space-y-1.5 sm:col-span-2">
        <Label htmlFor={`${prefixo}-complemento`}>Complemento</Label>
        <Input id={`${prefixo}-complemento`} maxLength={156} value={valor.complemento} onChange={(e) => mudar("complemento", e.target.value)} />
      </div>
      {!municipioFixo && (
        <div className="space-y-1.5 sm:col-span-6">
          <Label htmlFor={`${prefixo}-municipio`}>Código IBGE do município</Label>
          <Input
            id={`${prefixo}-municipio`}
            inputMode="numeric"
            maxLength={7}
            value={valor.municipioIbge}
            onChange={(e) => mudar("municipioIbge", e.target.value.replace(/\D/g, ""))}
            className="ident max-w-[180px]"
          />
          <p className="text-[12px] text-muted-foreground">7 dígitos, como 3550308 (São Paulo). O escritório pode ajudar.</p>
        </div>
      )}
    </div>
  );
}
