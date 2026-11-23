import type { Papel, TipoUsuario } from "@/types";

export const ROTULOS_PAPEL: Record<Papel, string> = {
  dono: "Dono do escritório",
  equipe: "Equipe do escritório",
  cliente: "Cliente",
};

export const DESCRICOES_PAPEL: Record<Papel, string> = {
  dono: "Acesso total ao escritório: equipe, clientes, dados e auditoria. Único por escritório.",
  equipe: "Atende os clientes do escritório e convida os usuários deles.",
  cliente: "Sócio da empresa atendida: emite notas e vê guias e documentos da própria empresa.",
};

export const ROTULOS_TIPO_USUARIO: Record<TipoUsuario, string> = {
  escritorio: "Escritório",
  cliente: "Cliente",
};

export function rotuloPapel(papel: Papel | null | undefined): string {
  return papel ? ROTULOS_PAPEL[papel] : "";
}
