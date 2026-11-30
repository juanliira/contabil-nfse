import { useState } from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { Link, Navigate, useLocation, useNavigate } from "react-router-dom";
import { ArrowRight, KeyRound, Lock, Mail } from "lucide-react";

import { AlertaErro, CampoFormulario } from "@/components/acesso/CampoFormulario";
import { AuthLayout } from "@/components/acesso/AuthLayout";
import { Button } from "@/components/ui/button";
import { useAuth } from "@/contexts/AuthContext";
import { mensagemErroApi } from "@/hooks/useErroApi";
import { toApiError } from "@/lib/apiError";
import { codigoDuasEtapasSchema, emailSchema } from "@/lib/validations";

const schemaSenha = z.object({
  email: emailSchema,
  senha: z.string().min(1, "Informe a senha."),
});

const schemaCodigo = z.object({ codigo: codigoDuasEtapasSchema });

type DadosSenha = z.infer<typeof schemaSenha>;
type DadosCodigo = z.infer<typeof schemaCodigo>;

/** Só caminho interno: "//host" ou "/\\host" virariam redirecionamento para outro site. */
function destinoSeguro(de: unknown): string {
  return typeof de === "string" && /^\/(?![/\\])/.test(de) ? de : "/";
}

export default function Login() {
  const { login, isAuthenticated, isLoading } = useAuth();
  const navigate = useNavigate();
  const localizacao = useLocation();
  const destino = destinoSeguro((localizacao.state as { de?: unknown } | null)?.de);
  const [etapa, setEtapa] = useState<"senha" | "codigo">("senha");
  const [erro, setErro] = useState("");

  const formSenha = useForm<DadosSenha>({ resolver: zodResolver(schemaSenha), mode: "onBlur" });

  if (!isLoading && isAuthenticated) {
    return <Navigate to={destino} replace />;
  }

  const enviarSenha = async (dados: DadosSenha) => {
    setErro("");
    try {
      const resultado = await login(dados.email, dados.senha);
      if (resultado.tipo === "codigo") {
        setEtapa("codigo");
        return;
      }
      navigate(destino, { replace: true });
    } catch (e) {
      setErro(mensagemErroApi(e, "Não foi possível entrar."));
    }
  };

  if (etapa === "codigo") {
    return (
      <EtapaCodigo
        onEntrou={() => navigate(destino, { replace: true })}
        onRecomecar={(mensagem) => {
          formSenha.resetField("senha");
          setErro(mensagem);
          setEtapa("senha");
        }}
      />
    );
  }

  const { errors, isSubmitting } = formSenha.formState;

  return (
    <AuthLayout titulo="Acessar o sistema" subtitulo="Entre com seu e-mail e senha" apresentarRecursos>
      <AlertaErro mensagem={erro} />
      <form onSubmit={formSenha.handleSubmit(enviarSenha)} className="space-y-5" noValidate>
        <CampoFormulario
          id="email"
          rotulo="E-mail"
          type="email"
          icone={Mail}
          placeholder="seu@email.com"
          autoComplete="email"
          disabled={isSubmitting}
          erro={errors.email?.message}
          {...formSenha.register("email")}
        />
        <div className="space-y-1">
          <CampoFormulario
            id="senha"
            rotulo="Senha"
            type="password"
            icone={Lock}
            placeholder="••••••••"
            autoComplete="current-password"
            disabled={isSubmitting}
            erro={errors.senha?.message}
            {...formSenha.register("senha")}
          />
          <div className="text-right">
            <Link to="/recuperar-senha" className="text-[11px] font-semibold text-primary hover:underline">
              Esqueci minha senha
            </Link>
          </div>
        </div>
        <Button type="submit" className="h-11 w-full gap-2 text-[14px] font-semibold" disabled={isSubmitting}>
          {isSubmitting ? "Entrando…" : "Entrar"}
          {!isSubmitting && <ArrowRight className="h-4 w-4" />}
        </Button>
      </form>
      <p className="mt-7 text-center text-[12px] text-muted-foreground">
        É um escritório e ainda não tem conta?{" "}
        <Link to="/cadastro" className="font-semibold text-primary hover:underline">
          Criar conta
        </Link>
      </p>
    </AuthLayout>
  );
}

interface EtapaCodigoProps {
  onEntrou: () => void;
  /** O desafio venceu ou as tentativas acabaram: volta para a senha com o motivo. */
  onRecomecar: (mensagem: string) => void;
}

function EtapaCodigo({ onEntrou, onRecomecar }: EtapaCodigoProps) {
  const { loginComCodigo } = useAuth();
  const [erro, setErro] = useState("");
  const {
    register,
    handleSubmit,
    resetField,
    formState: { errors, isSubmitting },
  } = useForm<DadosCodigo>({ resolver: zodResolver(schemaCodigo) });

  const enviar = async ({ codigo }: DadosCodigo) => {
    setErro("");
    try {
      await loginComCodigo(codigo);
      onEntrou();
    } catch (e) {
      if (toApiError(e).codigo === "DESAFIO_LOGIN_EXPIRADO") {
        onRecomecar("O tempo para digitar o código acabou. Entre de novo.");
        return;
      }
      resetField("codigo");
      setErro(mensagemErroApi(e, "Código inválido."));
    }
  };

  return (
    <AuthLayout titulo="Verificação em duas etapas" subtitulo="Digite o código de 6 dígitos do seu aplicativo autenticador.">
      <AlertaErro mensagem={erro} />
      <form onSubmit={handleSubmit(enviar)} className="space-y-5" noValidate>
        <CampoFormulario
          id="codigo"
          rotulo="Código"
          icone={KeyRound}
          inputMode="numeric"
          autoComplete="one-time-code"
          autoFocus
          placeholder="000000"
          disabled={isSubmitting}
          erro={errors.codigo?.message}
          {...register("codigo")}
        />
        <p className="text-[12px] text-muted-foreground">Sem o celular? Digite um dos códigos de recuperação que você guardou.</p>
        <Button type="submit" className="h-11 w-full text-[14px] font-semibold" disabled={isSubmitting}>
          {isSubmitting ? "Conferindo…" : "Confirmar"}
        </Button>
      </form>
      <p className="mt-7 text-center text-[12px] text-muted-foreground">
        <button type="button" onClick={() => onRecomecar("")} className="font-semibold text-primary hover:underline">
          Voltar e entrar com outra conta
        </button>
      </p>
    </AuthLayout>
  );
}
