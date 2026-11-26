import { lazy, type ReactNode } from "react";
import type { RouteObject } from "react-router-dom";

import { ProtectedRoute } from "@/components/auth/ProtectedRoute";
import { permissaoDaRota, type RotaComPermissao } from "@/config/permissoesRotas";

const Login = lazy(() => import("@/pages/Login"));
const Cadastro = lazy(() => import("@/pages/Cadastro"));
const VerificarEmail = lazy(() => import("@/pages/VerificarEmail"));
const RecuperarSenha = lazy(() => import("@/pages/RecuperarSenha"));
const RedefinirSenha = lazy(() => import("@/pages/RedefinirSenha"));
const AceitarConvite = lazy(() => import("@/pages/AceitarConvite"));
const Privacidade = lazy(() => import("@/pages/Privacidade"));
const Termos = lazy(() => import("@/pages/Termos"));
const Painel = lazy(() => import("@/pages/Painel"));
const Usuarios = lazy(() => import("@/pages/Usuarios"));
const Empresas = lazy(() => import("@/pages/Empresas"));
const EmpresaDetalhe = lazy(() => import("@/pages/EmpresaDetalhe"));
const Auditoria = lazy(() => import("@/pages/Auditoria"));
const Agendamentos = lazy(() => import("@/pages/Agendamentos"));
const Notas = lazy(() => import("@/pages/Notas"));
const EmitirNota = lazy(() => import("@/pages/EmitirNota"));
const NotaDetalhe = lazy(() => import("@/pages/NotaDetalhe"));
const Guias = lazy(() => import("@/pages/Guias"));
const ProLabore = lazy(() => import("@/pages/ProLabore"));
const Conta = lazy(() => import("@/pages/Conta"));
const Seguranca = lazy(() => import("@/pages/Seguranca"));
const AcessoNegado = lazy(() => import("@/pages/AcessoNegado"));
const NotFound = lazy(() => import("@/pages/NotFound"));

function protegida(rota: RotaComPermissao, elemento: ReactNode): RouteObject {
  return { path: rota, element: <ProtectedRoute permissao={permissaoDaRota(rota)}>{elemento}</ProtectedRoute> };
}

export const routes: RouteObject[] = [
  { path: "/login", element: <Login /> },
  { path: "/cadastro", element: <Cadastro /> },
  { path: "/recuperar-senha", element: <RecuperarSenha /> },
  { path: "/redefinir-senha", element: <RedefinirSenha /> },
  { path: "/aceitar-convite", element: <AceitarConvite /> },
  // Textos legais: públicos, para o cadastro poder linkar antes de existir conta.
  { path: "/privacidade", element: <Privacidade /> },
  { path: "/termos", element: <Termos /> },
  // Com `?token=` funciona sem login; sem token é a tela de espera do logado.
  { path: "/verificar-email", element: <VerificarEmail /> },

  protegida("/", <Painel />),
  protegida("/empresas", <Empresas />),
  { path: "/empresas/:id", element: <ProtectedRoute permissao={permissaoDaRota("/empresas")}><EmpresaDetalhe /></ProtectedRoute> },
  protegida("/notas", <Notas />),
  protegida("/agendamentos", <Agendamentos />),
  protegida("/notas/emitir", <EmitirNota />),
  { path: "/notas/:empresaId/:notaId", element: <ProtectedRoute permissao={permissaoDaRota("/notas")}><NotaDetalhe /></ProtectedRoute> },
  protegida("/guias", <Guias />),
  protegida("/pro-labore", <ProLabore />),
  protegida("/usuarios", <Usuarios />),
  protegida("/auditoria", <Auditoria />),
  protegida("/conta", <Conta />),
  // Única tela antes de ativar as duas etapas obrigatórias (escritório).
  {
    path: "/seguranca",
    element: (
      <ProtectedRoute permissao={permissaoDaRota("/seguranca")} permitirSemDuasEtapas>
        <Seguranca />
      </ProtectedRoute>
    ),
  },
  { path: "/acesso-negado", element: <ProtectedRoute>{<AcessoNegado />}</ProtectedRoute> },

  { path: "*", element: <NotFound /> },
];
