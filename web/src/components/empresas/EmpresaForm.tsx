import { useState } from "react";
import { Controller, useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { Search } from "lucide-react";

import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { useErroApi } from "@/hooks/useErroApi";
import { decimalParaTexto, paraDecimal } from "@/lib/moeda";
import { cnpjValido, emailSchema, formatarCnpj } from "@/lib/validations";
import { empresaService, type DadosEmpresa } from "@/services/empresaService";
import type { Empresa } from "@/types";

const SEM_VALOR = "nenhum";

const schema = z.object({
  cnpj: z.string().trim().refine(cnpjValido, "CNPJ inválido."),
  razaoSocial: z.string().trim().min(2, "Informe a razão social.").max(200),
  nomeFantasia: z.string().trim().max(200).optional(),
  inscricaoMunicipal: z.string().trim().max(30).optional(),
  municipioNome: z.string().trim().max(100).optional(),
  municipioIbge: z
    .string()
    .trim()
    .optional()
    .refine((v) => !v || /^\d{7}$/.test(v), "O código IBGE tem 7 dígitos."),
  uf: z
    .string()
    .trim()
    .optional()
    .refine((v) => !v || /^[A-Za-z]{2}$/.test(v), "Use a sigla (ex.: SP)."),
  logradouro: z.string().trim().max(150).optional(),
  numero: z.string().trim().max(20).optional(),
  complemento: z.string().trim().max(100).optional(),
  bairro: z.string().trim().max(100).optional(),
  cep: z
    .string()
    .trim()
    .optional()
    .refine((v) => !v || /^\d{5}-?\d{3}$/.test(v), "CEP inválido."),
  anexoSimples: z.enum(["III", "IV", "V", SEM_VALOR]),
  receita: z.string().refine((v) => paraDecimal(v) !== null, "Valor inválido (ex.: 120.000,00)."),
  serieDps: z.string().trim().regex(/^\d{1,5}$/, "Só números (até 5)."),
  ambienteEmissao: z.enum(["producao_restrita", "producao"]),
  emails: z
    .string()
    .optional()
    .refine((v) => !v || v.split(/[,;\s]+/).filter(Boolean).every((e) => emailSchema.safeParse(e).success), "Confira os e-mails."),
});

type Dados = z.infer<typeof schema>;

function paraFormulario(e?: Empresa): Dados {
  return {
    cnpj: e ? formatarCnpj(e.cnpj) : "",
    razaoSocial: e?.razaoSocial ?? "",
    nomeFantasia: e?.nomeFantasia ?? "",
    inscricaoMunicipal: e?.inscricaoMunicipal ?? "",
    municipioNome: e?.municipioNome ?? "",
    municipioIbge: e?.municipioIbge ?? "",
    uf: e?.uf ?? "",
    logradouro: e?.endereco?.logradouro ?? "",
    numero: e?.endereco?.numero ?? "",
    complemento: e?.endereco?.complemento ?? "",
    bairro: e?.endereco?.bairro ?? "",
    cep: e?.endereco?.cep ?? "",
    anexoSimples: e?.anexoSimples ?? SEM_VALOR,
    receita: e ? decimalParaTexto(e.receitaInicial12m) : "0,00",
    serieDps: e?.serieDps ?? "1",
    ambienteEmissao: e?.ambienteEmissao ?? "producao_restrita",
    emails: e?.emailsPadrao.join(", ") ?? "",
  };
}

function paraApi(d: Dados): DadosEmpresa {
  const ou = (v?: string) => (v && v.trim() !== "" ? v.trim() : null);
  return {
    cnpj: d.cnpj,
    razaoSocial: d.razaoSocial,
    nomeFantasia: ou(d.nomeFantasia),
    inscricaoMunicipal: ou(d.inscricaoMunicipal),
    municipioNome: ou(d.municipioNome),
    municipioIbge: ou(d.municipioIbge),
    uf: ou(d.uf)?.toUpperCase() ?? null,
    endereco: { logradouro: ou(d.logradouro), numero: ou(d.numero), complemento: ou(d.complemento), bairro: ou(d.bairro), cep: ou(d.cep) },
    anexoSimples: d.anexoSimples === SEM_VALOR ? null : d.anexoSimples,
    receitaInicial12m: paraDecimal(d.receita) ?? "0.00",
    serieDps: d.serieDps,
    ambienteEmissao: d.ambienteEmissao,
    emailsPadrao: (d.emails ?? "").split(/[,;\s]+/).filter(Boolean),
  };
}

function Campo({ id, rotulo, erro, children, className }: { id: string; rotulo: string; erro?: string; children: React.ReactNode; className?: string }) {
  return (
    <div className={`space-y-1.5 ${className ?? ""}`}>
      <Label htmlFor={id}>{rotulo}</Label>
      {children}
      {erro && <p className="text-xs text-destructive">{erro}</p>}
    </div>
  );
}

interface EmpresaFormProps {
  contaId: string;
  inicial?: Empresa;
  /** Botão "Buscar" no CNPJ (só para quem gerencia empresas). */
  comConsultaCnpj?: boolean;
  somenteLeitura?: boolean;
  salvando?: boolean;
  textoBotao?: string;
  onSalvar?: (dados: DadosEmpresa) => void;
}

/** Cadastro e configuração fiscal da empresa (ESPECIFICACAO M2). */
export function EmpresaForm({ contaId, inicial, comConsultaCnpj = false, somenteLeitura = false, salvando = false, textoBotao = "Salvar", onSalvar }: EmpresaFormProps) {
  const mostrarErro = useErroApi();
  const [consultando, setConsultando] = useState(false);
  const form = useForm<Dados>({ resolver: zodResolver(schema), defaultValues: paraFormulario(inicial) });
  const { errors } = form.formState;

  const buscarCnpj = async () => {
    const cnpj = form.getValues("cnpj");
    if (!cnpjValido(cnpj)) {
      form.setError("cnpj", { message: "CNPJ inválido." });
      return;
    }
    setConsultando(true);
    try {
      const d = await empresaService.consultarCnpj(contaId, cnpj);
      form.setValue("razaoSocial", d.razaoSocial, { shouldValidate: true });
      form.setValue("nomeFantasia", d.nomeFantasia ?? "");
      form.setValue("municipioNome", d.municipioNome ?? "");
      form.setValue("municipioIbge", d.municipioIbge ?? "");
      form.setValue("uf", d.uf ?? "");
      form.setValue("logradouro", d.endereco.logradouro ?? "");
      form.setValue("numero", d.endereco.numero ?? "");
      form.setValue("complemento", d.endereco.complemento ?? "");
      form.setValue("bairro", d.endereco.bairro ?? "");
      form.setValue("cep", d.endereco.cep ?? "");
    } catch (erro) {
      mostrarErro(erro, { titulo: "Consulta de CNPJ" });
    } finally {
      setConsultando(false);
    }
  };

  return (
    <form onSubmit={form.handleSubmit((d) => onSalvar?.(paraApi(d)))} className="space-y-6" noValidate>
      <fieldset disabled={somenteLeitura || salvando} className="space-y-6">
        <section className="grid gap-4 sm:grid-cols-2">
          <Campo id="empresa-cnpj" rotulo="CNPJ" erro={errors.cnpj?.message}>
            <div className="flex gap-2">
              <Controller
                control={form.control}
                name="cnpj"
                render={({ field }) => (
                  <Input
                    id="empresa-cnpj"
                    inputMode="text"
                    autoCapitalize="characters"
                    placeholder="00.000.000/0000-00"
                    aria-invalid={!!errors.cnpj}
                    value={field.value}
                    onChange={(e) => field.onChange(formatarCnpj(e.target.value))}
                    onBlur={field.onBlur}
                  />
                )}
              />
              {comConsultaCnpj && (
                <Button type="button" variant="outline" className="shrink-0 gap-1.5" onClick={() => void buscarCnpj()} disabled={consultando}>
                  <Search className="h-4 w-4" aria-hidden="true" />
                  {consultando ? "Buscando…" : "Buscar"}
                </Button>
              )}
            </div>
          </Campo>
          <Campo id="empresa-razao" rotulo="Razão social" erro={errors.razaoSocial?.message}>
            <Input id="empresa-razao" aria-invalid={!!errors.razaoSocial} {...form.register("razaoSocial")} />
          </Campo>
          <Campo id="empresa-fantasia" rotulo="Nome fantasia (opcional)">
            <Input id="empresa-fantasia" {...form.register("nomeFantasia")} />
          </Campo>
          <Campo id="empresa-im" rotulo="Inscrição municipal" erro={errors.inscricaoMunicipal?.message}>
            <Input id="empresa-im" {...form.register("inscricaoMunicipal")} />
          </Campo>
        </section>

        <section className="grid gap-4 sm:grid-cols-4">
          <Campo id="empresa-municipio" rotulo="Município" className="sm:col-span-2">
            <Input id="empresa-municipio" {...form.register("municipioNome")} />
          </Campo>
          <Campo id="empresa-ibge" rotulo="Código IBGE" erro={errors.municipioIbge?.message}>
            <Input id="empresa-ibge" inputMode="numeric" maxLength={7} {...form.register("municipioIbge")} />
          </Campo>
          <Campo id="empresa-uf" rotulo="UF" erro={errors.uf?.message}>
            <Input id="empresa-uf" maxLength={2} className="uppercase" {...form.register("uf")} />
          </Campo>
          <Campo id="empresa-logradouro" rotulo="Endereço" className="sm:col-span-2">
            <Input id="empresa-logradouro" {...form.register("logradouro")} />
          </Campo>
          <Campo id="empresa-numero" rotulo="Número">
            <Input id="empresa-numero" {...form.register("numero")} />
          </Campo>
          <Campo id="empresa-cep" rotulo="CEP" erro={errors.cep?.message}>
            <Input id="empresa-cep" inputMode="numeric" {...form.register("cep")} />
          </Campo>
          <Campo id="empresa-complemento" rotulo="Complemento" className="sm:col-span-2">
            <Input id="empresa-complemento" {...form.register("complemento")} />
          </Campo>
          <Campo id="empresa-bairro" rotulo="Bairro" className="sm:col-span-2">
            <Input id="empresa-bairro" {...form.register("bairro")} />
          </Campo>
        </section>

        <section className="grid gap-4 sm:grid-cols-2">
          <Controller
            control={form.control}
            name="anexoSimples"
            render={({ field }) => (
              <Campo id="empresa-anexo" rotulo="Anexo do Simples Nacional">
                <Select value={field.value} onValueChange={field.onChange} disabled={somenteLeitura}>
                  <SelectTrigger id="empresa-anexo">
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value={SEM_VALOR}>Não informado</SelectItem>
                    <SelectItem value="III">Anexo III</SelectItem>
                    <SelectItem value="IV">Anexo IV</SelectItem>
                    <SelectItem value="V">Anexo V</SelectItem>
                  </SelectContent>
                </Select>
              </Campo>
            )}
          />
          <Campo id="empresa-receita" rotulo="Receita dos últimos 12 meses (R$)" erro={errors.receita?.message}>
            <Input id="empresa-receita" inputMode="decimal" className="num" {...form.register("receita")} />
          </Campo>
          <Campo id="empresa-serie" rotulo="Série da DPS" erro={errors.serieDps?.message}>
            <Input id="empresa-serie" inputMode="numeric" className="num" {...form.register("serieDps")} />
          </Campo>
          <Controller
            control={form.control}
            name="ambienteEmissao"
            render={({ field }) => (
              <Campo id="empresa-ambiente" rotulo="Ambiente de emissão">
                <Select value={field.value} onValueChange={field.onChange} disabled={somenteLeitura}>
                  <SelectTrigger id="empresa-ambiente">
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="producao_restrita">Produção restrita (testes)</SelectItem>
                    <SelectItem value="producao">Produção</SelectItem>
                  </SelectContent>
                </Select>
              </Campo>
            )}
          />
          <Campo id="empresa-emails" rotulo="E-mails que recebem as notas (separados por vírgula)" erro={errors.emails?.message} className="sm:col-span-2">
            <Input id="empresa-emails" {...form.register("emails")} />
          </Campo>
        </section>
      </fieldset>

      {!somenteLeitura && onSalvar && (
        <Button type="submit" disabled={salvando}>
          {salvando ? "Salvando…" : textoBotao}
        </Button>
      )}
    </form>
  );
}
