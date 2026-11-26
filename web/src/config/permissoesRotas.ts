import type { Permissao } from "@/types";

/**
 * Mapa único rota → permissão de entrada. `routes.tsx` e `AppSidebar` leem
 * daqui, então nunca divergem. `null` = qualquer usuário autenticado; lista =
 * basta ter **alguma** delas.
 */
export type ExigenciaRota = Permissao | readonly Permissao[] | null;

export const PERMISSOES_ROTAS = {
  "/": null,
  "/empresas": "empresas.ver",
  "/notas": "notas.ver",
  "/agendamentos": "notas.ver",
  "/guias": "guias.ver",
  "/pro-labore": "documentos.ver",
  "/notas/emitir": "notas.emitir",
  "/usuarios": "usuarios.ver",
  "/auditoria": "auditoria.ver",
  "/conta": null,
  "/seguranca": null,
} as const satisfies Record<string, ExigenciaRota>;

export type RotaComPermissao = keyof typeof PERMISSOES_ROTAS;

export function permissaoDaRota(rota: RotaComPermissao): ExigenciaRota {
  return PERMISSOES_ROTAS[rota];
}

/** Aplica a exigência da rota a um verificador de permissão. */
export function atendeExigencia(exigencia: ExigenciaRota, can: (p: Permissao) => boolean): boolean {
  if (exigencia === null) return true;
  if (typeof exigencia === "string") return can(exigencia);
  return exigencia.some(can);
}
