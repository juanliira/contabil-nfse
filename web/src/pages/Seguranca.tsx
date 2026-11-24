import { useEffect, useState } from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { useNavigate } from "react-router-dom";
import QRCode from "qrcode";
import { KeyRound, ShieldCheck, ShieldAlert } from "lucide-react";

import { AlertaErro, CampoFormulario } from "@/components/acesso/CampoFormulario";
import { MainLayout } from "@/components/layout/MainLayout";
import { PageHeader } from "@/components/layout/PageHeader";
import { CodigosRecuperacao } from "@/components/seguranca/CodigosRecuperacao";
import { useReautenticacao } from "@/components/seguranca/useReautenticacao";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { useAuth } from "@/contexts/AuthContext";
import { mensagemErroApi, useErroApi } from "@/hooks/useErroApi";
import { codigoDuasEtapasSchema } from "@/lib/validations";
import { authService } from "@/services/authService";
import type { ConfiguracaoDuasEtapas } from "@/types";

const schemaCodigo = z.object({ codigo: codigoDuasEtapasSchema });
type DadosCodigo = z.infer<typeof schemaCodigo>;

/**
 * Verificação em duas etapas da própria pessoa. Para o escritório é obrigatória:
 * enquanto não ativar, todas as outras telas mandam para cá.
 */
export default function Seguranca() {
  const { usuario, precisaConfigurarDuasEtapas, entrarComUsuario, refreshUsuario } = useAuth();
  const navigate = useNavigate();
  const mostrarErro = useErroApi();
  const { executar, dialogo } = useReautenticacao();
  const [configuracao, setConfiguracao] = useState<ConfiguracaoDuasEtapas | null>(null);
  const [codigosNovos, setCodigosNovos] = useState<string[] | null>(null);
  const [ocupado, setOcupado] = useState(false);

  const ativa = usuario?.duasEtapas.ativa ?? false;

  const comecar = async () => {
    setOcupado(true);
    try {
      setConfiguracao(await executar(() => authService.iniciarDuasEtapas()));
    } catch (erro) {
      if (erro instanceof Error && erro.message === "Confirmação cancelada.") return;
      mostrarErro(erro, { titulo: "Não foi possível começar" });
    } finally {
      setOcupado(false);
    }
  };

  const gerarNovosCodigos = async () => {
    setOcupado(true);
    try {
      setCodigosNovos(await executar(() => authService.novosCodigosRecuperacao()));
      await refreshUsuario();
    } catch (erro) {
      if (erro instanceof Error && erro.message === "Confirmação cancelada.") return;
      mostrarErro(erro, { titulo: "Não foi possível gerar os códigos" });
    } finally {
      setOcupado(false);
    }
  };

  const desativar = async () => {
    setOcupado(true);
    try {
      entrarComUsuario(await executar(() => authService.desativarDuasEtapas()));
      setCodigosNovos(null);
    } catch (erro) {
      if (erro instanceof Error && erro.message === "Confirmação cancelada.") return;
      mostrarErro(erro, { titulo: "Não foi possível desativar" });
    } finally {
      setOcupado(false);
    }
  };

  return (
    <MainLayout>
      {dialogo}
      <PageHeader title="Segurança" subtitle="Verificação em duas etapas da sua conta." />

      {precisaConfigurarDuasEtapas && !configuracao && !codigosNovos && (
        <div role="alert" className="mb-5 flex gap-3 rounded-xl border border-warning/30 bg-warning/5 p-4 text-[14px]">
          <ShieldAlert className="mt-0.5 h-5 w-5 shrink-0 text-warning-texto" aria-hidden="true" />
          <p>
            Para proteger os dados fiscais dos clientes, quem é do escritório precisa ativar a verificação em duas etapas antes de
            continuar.
          </p>
        </div>
      )}

      {usuario?.duasEtapas.suspensa && (
        <p role="status" className="mb-4 max-w-2xl rounded-lg border border-warning/40 bg-warning/10 px-4 py-3 text-[14px] text-warning-texto">
          A verificação em duas etapas está suspensa neste ambiente: o login e as confirmações pedem só a senha.
        </p>
      )}

      <Card className="max-w-2xl">
        <CardHeader>
          <CardTitle className="flex items-center gap-2 text-[17px]">
            {ativa ? <ShieldCheck className="h-5 w-5 text-success-texto" aria-hidden="true" /> : <KeyRound className="h-5 w-5" aria-hidden="true" />}
            Verificação em duas etapas {ativa ? "ativa" : "desativada"}
          </CardTitle>
          <CardDescription>
            Além da senha, o login pede um código do aplicativo autenticador do seu celular (Google Authenticator, 1Password, Authy…).
          </CardDescription>
        </CardHeader>
        <CardContent className="space-y-5">
          {codigosNovos && (
            <>
              <CodigosRecuperacao codigos={codigosNovos} />
              {precisaConfigurarDuasEtapas === false && (
                <Button onClick={() => navigate("/")} variant="outline">
                  Guardei os códigos, continuar
                </Button>
              )}
            </>
          )}

          {!ativa && !configuracao && (
            <Button onClick={() => void comecar()} disabled={ocupado}>
              Ativar verificação em duas etapas
            </Button>
          )}

          {!ativa && configuracao && (
            <ConfirmarConfiguracao
              configuracao={configuracao}
              onAtivada={(codigos, atualizado) => {
                entrarComUsuario(atualizado);
                setConfiguracao(null);
                setCodigosNovos(codigos);
              }}
            />
          )}

          {ativa && !codigosNovos && (
            <div className="space-y-3">
              <p className="text-[14px] text-muted-foreground">
                Códigos de recuperação restantes: <span className="num font-semibold text-foreground">{usuario?.duasEtapas.codigosRecuperacaoRestantes ?? 0}</span>
              </p>
              <div className="flex flex-wrap gap-2">
                <Button variant="outline" onClick={() => void gerarNovosCodigos()} disabled={ocupado}>
                  Gerar novos códigos de recuperação
                </Button>
                {!usuario?.duasEtapas.obrigatoria && (
                  <Button variant="outline" className="text-destructive" onClick={() => void desativar()} disabled={ocupado}>
                    Desativar
                  </Button>
                )}
              </div>
            </div>
          )}
        </CardContent>
      </Card>
    </MainLayout>
  );
}

interface ConfirmarConfiguracaoProps {
  configuracao: ConfiguracaoDuasEtapas;
  onAtivada: (codigos: string[], usuario: Awaited<ReturnType<typeof authService.confirmarDuasEtapas>>["usuario"]) => void;
}

function ConfirmarConfiguracao({ configuracao, onAtivada }: ConfirmarConfiguracaoProps) {
  const [qrImagem, setQrImagem] = useState("");
  const [erro, setErro] = useState("");
  const {
    register,
    handleSubmit,
    resetField,
    formState: { errors, isSubmitting },
  } = useForm<DadosCodigo>({ resolver: zodResolver(schemaCodigo) });

  // QR gerado no navegador: o segredo nunca vai para um serviço de terceiros.
  useEffect(() => {
    let cancelado = false;
    QRCode.toDataURL(configuracao.uri, { margin: 1, width: 352, errorCorrectionLevel: "M" })
      .then((imagem) => !cancelado && setQrImagem(imagem))
      .catch(() => !cancelado && setQrImagem(""));
    return () => {
      cancelado = true;
    };
  }, [configuracao.uri]);

  const confirmar = async ({ codigo }: DadosCodigo) => {
    setErro("");
    try {
      const resultado = await authService.confirmarDuasEtapas(codigo);
      onAtivada(resultado.codigosRecuperacao, resultado.usuario);
    } catch (e) {
      resetField("codigo");
      setErro(mensagemErroApi(e, "Código inválido."));
    }
  };

  return (
    <div className="space-y-5">
      <ol className="list-decimal space-y-1 pl-5 text-[14px] text-muted-foreground">
        <li>Abra o aplicativo autenticador no celular e escolha adicionar conta.</li>
        <li>Leia o QR code abaixo (ou digite a chave).</li>
        <li>Digite o código de 6 dígitos que aparecer.</li>
      </ol>
      <div className="flex flex-col items-start gap-4 sm:flex-row sm:items-center">
        <div className="h-44 w-44 shrink-0 rounded-lg border bg-white p-2">
          {qrImagem && <img src={qrImagem} alt="QR code para o aplicativo autenticador" className="h-full w-full" />}
        </div>
        <div className="min-w-0 space-y-1">
          <p className="text-[13px] text-muted-foreground">Chave para digitar à mão</p>
          <p className="num break-all rounded-md border bg-muted/40 px-2 py-1 font-mono text-[13px]" data-testid="segredo-duas-etapas">
            {configuracao.segredo}
          </p>
        </div>
      </div>
      <AlertaErro mensagem={erro} />
      <form onSubmit={handleSubmit(confirmar)} className="max-w-xs space-y-4" noValidate>
        <CampoFormulario
          id="codigo-configuracao"
          rotulo="Código do aplicativo"
          inputMode="numeric"
          autoComplete="one-time-code"
          placeholder="000000"
          erro={errors.codigo?.message}
          {...register("codigo")}
        />
        <Button type="submit" disabled={isSubmitting}>
          {isSubmitting ? "Conferindo…" : "Ativar"}
        </Button>
      </form>
    </div>
  );
}
