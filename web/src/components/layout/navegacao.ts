import { Building2, CalendarDays, FileText, History, LayoutDashboard, Receipt, Settings, ShieldCheck, Users, Wallet, type LucideIcon } from "lucide-react";

import type { RotaComPermissao } from "@/config/permissoesRotas";
import type { TipoUsuario } from "@/types";

export interface ItemNavegacao {
  nome: string;
  href: RotaComPermissao;
  icone: LucideIcon;
  /** Aparece na barra inferior do celular. */
  noCelular?: boolean;
  /** Só para um dos lados (escritório ou cliente); sem isso, para os dois. */
  so?: TipoUsuario;
}

export interface GrupoNavegacao {
  titulo: string;
  itens: ItemNavegacao[];
}

// Cada item declara só a rota; a permissão vem de `permissoesRotas`.
// Etapas seguintes acrescentam Guias e Documentos.
export const NAVEGACAO: GrupoNavegacao[] = [
  {
    titulo: "Início",
    itens: [
      { nome: "Painel", href: "/", icone: LayoutDashboard, noCelular: true },
      { nome: "Empresas", href: "/empresas", icone: Building2, noCelular: true, so: "escritorio" },
      { nome: "Minha empresa", href: "/empresas", icone: Building2, noCelular: true, so: "cliente" },
      { nome: "Notas fiscais", href: "/notas", icone: FileText, noCelular: true },
      { nome: "Agendamentos", href: "/agendamentos", icone: CalendarDays },
      { nome: "Guias", href: "/guias", icone: Receipt, so: "escritorio" },
      { nome: "Impostos", href: "/guias", icone: Receipt, so: "cliente" },
      { nome: "Pró-labore", href: "/pro-labore", icone: Wallet, so: "cliente" },
    ],
  },
  {
    titulo: "Escritório",
    itens: [
      { nome: "Usuários", href: "/usuarios", icone: Users, noCelular: true },
      { nome: "Auditoria", href: "/auditoria", icone: History },
      { nome: "Dados do escritório", href: "/conta", icone: Settings, so: "escritorio" },
    ],
  },
  {
    titulo: "Minha conta",
    itens: [{ nome: "Segurança", href: "/seguranca", icone: ShieldCheck, noCelular: true }],
  },
];

export const TODOS_OS_ITENS: ItemNavegacao[] = NAVEGACAO.flatMap((g) => g.itens);

export function itemAtivo(href: string, pathname: string): boolean {
  return href === "/" ? pathname === "/" : pathname === href || pathname.startsWith(`${href}/`);
}

/** Item do menu da página atual (detalhes caem no item pai). */
export function itemDaPagina(pathname: string, tipo?: TipoUsuario): ItemNavegacao | undefined {
  const doLado = TODOS_OS_ITENS.filter((i) => !i.so || i.so === tipo);
  return doLado.find((i) => i.href !== "/" && itemAtivo(i.href, pathname)) ?? (pathname === "/" ? doLado[0] : undefined);
}
