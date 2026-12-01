import { useEffect, useRef } from "react";
import { Controller, useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { ImageUp, Trash2 } from "lucide-react";
import { z } from "zod";

import { Can } from "@/components/auth/Can";
import { MainLayout } from "@/components/layout/MainLayout";
import { PageHeader } from "@/components/layout/PageHeader";
import { EstadoErro } from "@/components/shared/EstadoErro";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Loading } from "@/components/ui/loading";
import { useAuth } from "@/contexts/AuthContext";
import { useToast } from "@/hooks/use-toast";
import { useErroApi } from "@/hooks/useErroApi";
import { usePermissao } from "@/hooks/usePermissao";
import { queryKeys } from "@/lib/queryKeys";
import { cnpjOpcionalSchema, formatarCnpj, formatarTelefone, telefoneOpcionalSchema } from "@/lib/validations";
import { contaService } from "@/services/contaService";
import type { Conta as TipoDadosConta } from "@/types";

const schema = z.object({
  nome: z.string().trim().min(2, "Informe o nome.").max(150),
  cnpj: cnpjOpcionalSchema,
  email: z.union([z.literal(""), z.string().trim().email("E-mail inválido.")]).optional(),
  telefone: telefoneOpcionalSchema,
});

type Dados = z.infer<typeof schema>;

const TIPOS_ACEITOS = "image/png,image/jpeg,image/webp";
const TAMANHO_MAXIMO_LOGO = 2 * 1024 * 1024;

function paraFormulario(conta: TipoDadosConta): Dados {
  return {
    nome: conta.nome,
    cnpj: conta.cnpj ? formatarCnpj(conta.cnpj) : "",
    email: conta.email ?? "",
    telefone: conta.telefone ? formatarTelefone(conta.telefone) : "",
  };
}

function CampoErro({ mensagem }: { mensagem?: string }) {
  return mensagem ? <p className="text-xs text-destructive">{mensagem}</p> : null;
}

export default function Conta() {
  const { conta: contaAuth, refreshUsuario } = useAuth();
  const contaId = contaAuth?.externalId ?? "";
  const { can } = usePermissao();
  const podeEditar = can("conta.gerenciar");
  const queryClient = useQueryClient();
  const mostrarErro = useErroApi();
  const { toast } = useToast();
  const seletorLogo = useRef<HTMLInputElement>(null);

  const conta = useQuery({
    queryKey: queryKeys.conta.detalhe(contaId),
    queryFn: () => contaService.buscar(contaId),
    enabled: contaId !== "",
  });

  const form = useForm<Dados>({
    resolver: zodResolver(schema),
    defaultValues: { nome: "", cnpj: "", email: "", telefone: "" },
  });
  const erros = form.formState.errors;

  useEffect(() => {
    if (conta.data) form.reset(paraFormulario(conta.data));
  }, [conta.data, form]);

  const aposSalvar = async (atualizada: TipoDadosConta, mensagem: string) => {
    queryClient.setQueryData(queryKeys.conta.detalhe(contaId), atualizada);
    await refreshUsuario();
    toast({ title: mensagem });
  };

  const salvar = useMutation({
    mutationFn: (d: Dados) =>
      contaService.atualizar(contaId, {
        nome: d.nome,
        cnpj: d.cnpj || undefined,
        email: d.email || undefined,
        telefone: d.telefone || undefined,
      }),
    onSuccess: (atualizada) => aposSalvar(atualizada, "Dados do escritório atualizados"),
    onError: (erro) => mostrarErro(erro, { titulo: "Erro ao salvar" }),
  });

  const enviarLogo = useMutation({
    mutationFn: (arquivo: File) => contaService.enviarLogo(contaId, arquivo),
    onSuccess: (atualizada) => aposSalvar(atualizada, "Logo atualizado"),
    onError: (erro) => mostrarErro(erro, { titulo: "Erro ao enviar o logo" }),
  });

  const removerLogo = useMutation({
    mutationFn: () => contaService.removerLogo(contaId),
    onSuccess: (atualizada) => aposSalvar(atualizada, "Logo removido"),
    onError: (erro) => mostrarErro(erro, { titulo: "Erro ao remover o logo" }),
  });

  const escolherLogo = (arquivo: File | undefined) => {
    if (!arquivo) return;
    if (arquivo.size > TAMANHO_MAXIMO_LOGO) {
      toast({ title: "Arquivo muito grande", description: "O logo pode ter no máximo 2 MB.", variant: "destructive" });
      return;
    }
    enviarLogo.mutate(arquivo);
  };

  return (
    <MainLayout>
      <PageHeader title="Dados do escritório" subtitle="O nome e o logo aparecem no portal dos seus clientes." />
      {conta.isLoading && <Loading />}
      {conta.isError && <EstadoErro erro={conta.error} onTentarNovamente={() => void conta.refetch()} />}
      {conta.data && (
        <div className="grid gap-6 lg:grid-cols-[1fr_320px]">
          <Card>
            <CardHeader>
              <CardTitle className="text-base">Dados da empresa</CardTitle>
              <CardDescription>Aparece no topo do portal dos seus clientes.</CardDescription>
            </CardHeader>
            <CardContent>
              <form onSubmit={form.handleSubmit((d) => salvar.mutate(d))} className="space-y-4" noValidate>
                <fieldset disabled={!podeEditar} className="grid gap-4 sm:grid-cols-2">
                  <div className="space-y-1.5 sm:col-span-2">
                    <Label htmlFor="nome">Nome do escritório</Label>
                    <Input id="nome" aria-invalid={!!erros.nome} {...form.register("nome")} />
                    <CampoErro mensagem={erros.nome?.message} />
                  </div>
                  <div className="space-y-1.5">
                    <Label htmlFor="cnpj">CNPJ (opcional)</Label>
                    <Controller
                      control={form.control}
                      name="cnpj"
                      render={({ field }) => (
                        <Input
                          id="cnpj"
                          inputMode="text"
                    autoCapitalize="characters"
                          placeholder="00.000.000/0000-00"
                          className="num"
                          aria-invalid={!!erros.cnpj}
                          value={field.value ?? ""}
                          onChange={(e) => field.onChange(formatarCnpj(e.target.value))}
                          onBlur={field.onBlur}
                        />
                      )}
                    />
                    <CampoErro mensagem={erros.cnpj?.message} />
                  </div>
                  <div className="space-y-1.5">
                    <Label htmlFor="email">E-mail de contato</Label>
                    <Input id="email" type="email" aria-invalid={!!erros.email} {...form.register("email")} />
                    <CampoErro mensagem={erros.email?.message} />
                  </div>
                  <div className="space-y-1.5">
                    <Label htmlFor="telefone">Telefone</Label>
                    <Controller
                      control={form.control}
                      name="telefone"
                      render={({ field }) => (
                        <Input
                          id="telefone"
                          inputMode="tel"
                          placeholder="(11) 99999-9999"
                          className="num"
                          aria-invalid={!!erros.telefone}
                          value={field.value ?? ""}
                          onChange={(e) => field.onChange(formatarTelefone(e.target.value))}
                          onBlur={field.onBlur}
                        />
                      )}
                    />
                    <CampoErro mensagem={erros.telefone?.message} />
                  </div>
                </fieldset>
                <Can permissao="conta.gerenciar">
                  <Button type="submit" disabled={salvar.isPending}>
                    {salvar.isPending ? "Salvando…" : "Salvar alterações"}
                  </Button>
                </Can>
              </form>
            </CardContent>
          </Card>

          <Card className="h-fit">
            <CardHeader>
              <CardTitle className="text-base">Logo</CardTitle>
              <CardDescription>PNG, JPG ou WebP, até 2 MB. Fundo transparente fica melhor.</CardDescription>
            </CardHeader>
            <CardContent className="space-y-4">
              <div className="flex h-36 items-center justify-center rounded-lg border border-dashed bg-muted/40 p-4">
                {conta.data.logoUrl ? (
                  <img src={conta.data.logoUrl} alt={`Logo de ${conta.data.nome}`} className="max-h-full max-w-full object-contain" />
                ) : (
                  <p className="text-sm text-muted-foreground">Nenhum logo enviado</p>
                )}
              </div>
              <Can permissao="conta.gerenciar">
                <input
                  ref={seletorLogo}
                  type="file"
                  accept={TIPOS_ACEITOS}
                  className="sr-only"
                  aria-label="Selecionar arquivo de logo"
                  onChange={(e) => {
                    escolherLogo(e.target.files?.[0]);
                    e.target.value = "";
                  }}
                />
                <div className="flex gap-2">
                  <Button type="button" variant="outline" className="flex-1" disabled={enviarLogo.isPending} onClick={() => seletorLogo.current?.click()}>
                    <ImageUp className="h-4 w-4" aria-hidden="true" />
                    {enviarLogo.isPending ? "Enviando…" : conta.data.logoUrl ? "Trocar" : "Enviar logo"}
                  </Button>
                  {conta.data.logoUrl && (
                    <Button
                      type="button"
                      variant="ghost"
                      size="icon"
                      aria-label="Remover logo"
                      disabled={removerLogo.isPending}
                      onClick={() => removerLogo.mutate()}
                    >
                      <Trash2 className="h-4 w-4" />
                    </Button>
                  )}
                </div>
              </Can>
            </CardContent>
          </Card>
        </div>
      )}
    </MainLayout>
  );
}
