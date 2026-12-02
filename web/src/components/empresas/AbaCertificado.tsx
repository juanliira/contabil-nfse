import { useEffect, useRef, useState } from "react";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { Copy, Download, Eye, EyeOff, ShieldCheck, ShieldAlert, Upload } from "lucide-react";

import { AlertaErro, CampoFormulario } from "@/components/acesso/CampoFormulario";
import { useReautenticacao } from "@/components/seguranca/useReautenticacao";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Label } from "@/components/ui/label";
import { useToast } from "@/hooks/use-toast";
import { mensagemErroApi, useErroApi } from "@/hooks/useErroApi";
import { formatarData } from "@/lib/datas";
import { queryKeys } from "@/lib/queryKeys";
import { formatarCnpj } from "@/lib/validations";
import { certificadoService } from "@/services/certificadoService";
import type { Empresa } from "@/types";

/** Some da tela depois disso: a senha não fica exposta se a pessoa sair da frente do computador. */
const SEGUNDOS_SENHA_VISIVEL = 30;
const CANCELADA = "Confirmação cancelada.";

interface Props {
  contaId: string;
  empresa: Empresa;
  podeEnviar: boolean;
  podeRevelar: boolean;
  podeBaixar: boolean;
}

/**
 * Certificado A1 da empresa (ESPECIFICACAO §8, RN12). Quem envia é o escritório (D12);
 * a senha e o arquivo exigem permissões distintas e reautenticação.
 */
export function AbaCertificado({ contaId, empresa, podeEnviar, podeRevelar, podeBaixar }: Props) {
  const queryClient = useQueryClient();
  const mostrarErro = useErroApi();
  const { toast } = useToast();
  const { executar, dialogo } = useReautenticacao();
  const [senhaVisivel, setSenhaVisivel] = useState<string | null>(null);
  const [ocupado, setOcupado] = useState(false);
  const certificado = empresa.certificado;

  useEffect(() => {
    if (senhaVisivel === null) return;
    const timer = window.setTimeout(() => setSenhaVisivel(null), SEGUNDOS_SENHA_VISIVEL * 1000);
    return () => window.clearTimeout(timer);
  }, [senhaVisivel]);

  const verSenha = async () => {
    setOcupado(true);
    try {
      setSenhaVisivel(await executar(() => certificadoService.revelarSenha(contaId, empresa.id)));
    } catch (erro) {
      if (!(erro instanceof Error && erro.message === CANCELADA)) mostrarErro(erro, { titulo: "Senha do certificado" });
    } finally {
      setOcupado(false);
    }
  };

  const baixar = async () => {
    setOcupado(true);
    try {
      const arquivo = await executar(() => certificadoService.baixar(contaId, empresa.id));
      const url = URL.createObjectURL(arquivo);
      const link = document.createElement("a");
      link.href = url;
      link.download = `certificado-${empresa.cnpj}.pfx`;
      link.click();
      URL.revokeObjectURL(url);
    } catch (erro) {
      if (!(erro instanceof Error && erro.message === CANCELADA)) mostrarErro(erro, { titulo: "Baixar certificado" });
    } finally {
      setOcupado(false);
    }
  };

  const copiar = async () => {
    if (!senhaVisivel) return;
    try {
      await navigator.clipboard.writeText(senhaVisivel);
      toast({ title: "Senha copiada" });
    } catch {
      toast({ title: "Não foi possível copiar", variant: "destructive" });
    }
  };

  return (
    <div className="grid gap-6 lg:grid-cols-2">
      {dialogo}
      <Card>
        <CardHeader>
          <CardTitle className="flex items-center gap-2 text-[16px]">
            {certificado && !certificado.vencido ? (
              <ShieldCheck className="h-5 w-5 text-success-texto" aria-hidden="true" />
            ) : (
              <ShieldAlert className="h-5 w-5 text-warning-texto" aria-hidden="true" />
            )}
            {certificado ? (certificado.vencido ? "Certificado vencido" : "Certificado válido") : "Sem certificado"}
          </CardTitle>
          <CardDescription>
            {certificado
              ? "Usado para assinar as notas desta empresa."
              : podeEnviar
                ? "Envie o certificado digital A1 (.pfx ou .p12) da empresa."
                : "O escritório de contabilidade envia o certificado digital da sua empresa. Quando ele estiver aqui, você poderá emitir notas."}
          </CardDescription>
        </CardHeader>
        {certificado && (
          <CardContent className="space-y-4">
            <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1.5 text-[14px]">
              <dt className="text-muted-foreground">Titular</dt>
              <dd>{certificado.titular}</dd>
              <dt className="text-muted-foreground">CNPJ</dt>
              <dd className="num">{formatarCnpj(certificado.cnpjTitular)}</dd>
              <dt className="text-muted-foreground">Válido até</dt>
              <dd className="num">
                {formatarData(certificado.validoAte)}
                {!certificado.vencido && ` (${certificado.diasParaVencer} ${certificado.diasParaVencer === 1 ? "dia" : "dias"})`}
              </dd>
              {certificado.emissor && (
                <>
                  <dt className="text-muted-foreground">Emissor</dt>
                  <dd>{certificado.emissor}</dd>
                </>
              )}
            </dl>

            {(podeRevelar || podeBaixar) && (
              <div className="space-y-3 border-t pt-4">
                <p className="text-[13px] text-muted-foreground">O acesso à senha ou ao arquivo exige reautenticação e fica registrado na auditoria.</p>
                {podeRevelar && senhaVisivel !== null && (
                  <div className="flex flex-wrap items-center gap-2">
                    <code className="num rounded-md border bg-muted/40 px-2 py-1 font-mono text-[14px]" aria-label="Senha do certificado">
                      {senhaVisivel}
                    </code>
                    <Button type="button" variant="outline" size="sm" className="gap-1.5" onClick={() => void copiar()}>
                      <Copy className="h-4 w-4" aria-hidden="true" />
                      Copiar
                    </Button>
                    <Button type="button" variant="ghost" size="sm" className="gap-1.5" onClick={() => setSenhaVisivel(null)}>
                      <EyeOff className="h-4 w-4" aria-hidden="true" />
                      Esconder
                    </Button>
                  </div>
                )}
                <div className="flex flex-wrap gap-2">
                  {podeRevelar && senhaVisivel === null && (
                    <Button type="button" variant="outline" size="sm" className="gap-1.5" onClick={() => void verSenha()} disabled={ocupado}>
                      <Eye className="h-4 w-4" aria-hidden="true" />
                      Ver senha
                    </Button>
                  )}
                  {podeBaixar && (
                    <Button type="button" variant="outline" size="sm" className="gap-1.5" onClick={() => void baixar()} disabled={ocupado}>
                      <Download className="h-4 w-4" aria-hidden="true" />
                      Baixar arquivo
                    </Button>
                  )}
                </div>
              </div>
            )}
          </CardContent>
        )}
      </Card>

      {podeEnviar && (
        <EnviarCertificado
          contaId={contaId}
          empresaId={empresa.id}
          trocar={certificado !== null}
          // O certificado muda as pendências: detalhe e lista (menu lateral e contadores).
          onEnviado={() => queryClient.invalidateQueries({ queryKey: queryKeys.empresas.todos(contaId) })}
        />
      )}
    </div>
  );
}

interface EnviarProps {
  contaId: string;
  empresaId: number;
  trocar: boolean;
  onEnviado: () => Promise<unknown>;
}

function EnviarCertificado({ contaId, empresaId, trocar, onEnviado }: EnviarProps) {
  const { toast } = useToast();
  const seletor = useRef<HTMLInputElement>(null);
  const [arquivo, setArquivo] = useState<File | null>(null);
  const [senha, setSenha] = useState("");
  const [erro, setErro] = useState("");
  const { executar, dialogo } = useReautenticacao();

  const enviar = useMutation({
    // Trocar o A1 é ação sensível (§4.1): a API pede confirmação recente e a caixa repete o envio.
    mutationFn: () => executar(() => certificadoService.enviar(contaId, empresaId, arquivo as File, senha)),
    onSuccess: async () => {
      // Limpa na hora: a senha digitada não fica no estado da tela.
      setSenha("");
      setArquivo(null);
      if (seletor.current) seletor.current.value = "";
      toast({ title: "Certificado salvo" });
      await onEnviado();
    },
    onError: (e) => {
      if (!(e instanceof Error && e.message === CANCELADA)) setErro(mensagemErroApi(e, "Não foi possível enviar o certificado."));
    },
  });

  return (
    <Card>
      {dialogo}
      <CardHeader>
        <CardTitle className="text-[16px]">{trocar ? "Trocar certificado" : "Enviar certificado"}</CardTitle>
        <CardDescription>O arquivo é conferido na hora (senha, CNPJ da empresa e validade) e guardado cifrado.</CardDescription>
      </CardHeader>
      <CardContent>
        <form
          className="space-y-4"
          noValidate
          onSubmit={(e) => {
            e.preventDefault();
            setErro("");
            if (!arquivo || senha === "") {
              setErro("Escolha o arquivo e digite a senha do certificado.");
              return;
            }
            enviar.mutate();
          }}
        >
          <AlertaErro mensagem={erro} />
          <div className="space-y-1.5">
            <Label htmlFor="certificado-arquivo">Arquivo do certificado (.pfx ou .p12)</Label>
            <input
              ref={seletor}
              id="certificado-arquivo"
              type="file"
              accept=".pfx,.p12,application/x-pkcs12"
              onChange={(e) => setArquivo(e.target.files?.[0] ?? null)}
              hidden
            />
            <div className="flex flex-wrap items-center gap-3">
              <Button
                type="button"
                variant="outline"
                size="sm"
                onClick={() => seletor.current?.click()}
                aria-describedby="certificado-arquivo-selecionado"
              >
                Escolher arquivo
              </Button>
              <span id="certificado-arquivo-selecionado" role="status" className="min-w-0 break-all text-sm text-muted-foreground">
                {arquivo?.name ?? "Nenhum arquivo escolhido"}
              </span>
            </div>
          </div>
          <CampoFormulario
            id="certificado-senha"
            rotulo="Senha do certificado"
            type="password"
            autoComplete="off"
            value={senha}
            onChange={(e) => setSenha(e.target.value)}
          />
          <Button type="submit" className="gap-2" disabled={enviar.isPending}>
            <Upload className="h-4 w-4" aria-hidden="true" />
            {enviar.isPending ? "Enviando…" : trocar ? "Trocar certificado" : "Enviar certificado"}
          </Button>
        </form>
      </CardContent>
    </Card>
  );
}
