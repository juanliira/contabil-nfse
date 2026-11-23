import { useEffect, useRef, useState } from "react";
import { Link, useNavigate, useSearchParams } from "react-router-dom";
import { MailCheck } from "lucide-react";

import { AlertaErro, AlertaSucesso } from "@/components/acesso/CampoFormulario";
import { AuthLayout } from "@/components/acesso/AuthLayout";
import { Button } from "@/components/ui/button";
import { Loading } from "@/components/ui/loading";
import { useAuth } from "@/contexts/AuthContext";
import { mensagemErroApi } from "@/hooks/useErroApi";
import { authService } from "@/services/authService";

/**
 * Dois modos: com `?token=` confirma o e-mail; sem token, é a tela de espera
 * para quem está logado e ainda não verificou (com botão de reenvio).
 */
export default function VerificarEmail() {
  const [params] = useSearchParams();
  const token = params.get("token");
  const { usuario, isAuthenticated, refreshUsuario } = useAuth();
  const navigate = useNavigate();
  const [estado, setEstado] = useState<"verificando" | "ok" | "erro" | "espera">(token ? "verificando" : "espera");
  const [mensagem, setMensagem] = useState("");
  const [reenviando, setReenviando] = useState(false);
  const executou = useRef(false);

  useEffect(() => {
    if (!token || executou.current) return;
    executou.current = true;

    authService
      .verificarEmail(token)
      .then(async () => {
        setEstado("ok");
        if (isAuthenticated) await refreshUsuario().catch(() => undefined);
      })
      .catch((e) => {
        setEstado("erro");
        setMensagem(mensagemErroApi(e, "Link inválido ou expirado."));
      });
  }, [token, isAuthenticated, refreshUsuario]);

  useEffect(() => {
    if (estado === "espera" && usuario?.emailVerificado) navigate("/", { replace: true });
  }, [estado, usuario, navigate]);

  const reenviar = async () => {
    setReenviando(true);
    setMensagem("");
    try {
      await authService.reenviarVerificacaoEmail();
      setMensagem("Enviamos um novo link para o seu e-mail.");
    } catch (e) {
      setMensagem(mensagemErroApi(e));
    } finally {
      setReenviando(false);
    }
  };

  if (estado === "verificando") {
    return (
      <AuthLayout titulo="Verificando seu e-mail">
        <Loading text="Só um instante…" />
      </AuthLayout>
    );
  }

  if (estado === "ok") {
    return (
      <AuthLayout titulo="E-mail confirmado" subtitulo="Tudo certo! Sua conta está pronta.">
        <Button className="h-11 w-full" onClick={() => navigate(isAuthenticated ? "/" : "/login", { replace: true })}>
          {isAuthenticated ? "Ir para o sistema" : "Entrar"}
        </Button>
      </AuthLayout>
    );
  }

  if (estado === "erro") {
    return (
      <AuthLayout titulo="Não foi possível confirmar">
        <AlertaErro mensagem={mensagem} />
        <Button asChild variant="outline" className="h-11 w-full">
          <Link to={isAuthenticated ? "/verificar-email" : "/login"}>Voltar</Link>
        </Button>
      </AuthLayout>
    );
  }

  return (
    <AuthLayout
      titulo="Confirme seu e-mail"
      subtitulo={usuario ? `Enviamos um link para ${usuario.email}. Abra-o para ativar sua conta.` : "Abra o link que enviamos para o seu e-mail."}
    >
      <div className="mb-6 flex justify-center">
        <MailCheck className="h-12 w-12 text-foreground" aria-hidden="true" />
      </div>
      <AlertaSucesso mensagem={mensagem} />
      {isAuthenticated ? (
        <Button variant="outline" className="h-11 w-full" onClick={reenviar} disabled={reenviando}>
          {reenviando ? "Enviando…" : "Reenviar link"}
        </Button>
      ) : (
        <Button asChild className="h-11 w-full">
          <Link to="/login">Entrar</Link>
        </Button>
      )}
    </AuthLayout>
  );
}
