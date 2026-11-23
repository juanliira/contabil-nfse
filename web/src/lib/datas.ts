import { differenceInCalendarDays, format, isSameMonth, isSameYear } from "date-fns";
import { ptBR } from "date-fns/locale";

/**
 * A API manda datas sem hora como `YYYY-MM-DD`. `new Date("2027-04-24")` é meia-noite
 * em UTC, que no Brasil vira o dia 23: por isso a data é montada no fuso local.
 */
export function dataLocal(iso: string): Date {
  const [ano, mes, dia] = iso.slice(0, 10).split("-").map(Number);
  return new Date(ano, mes - 1, dia);
}

/** "24/04/2027". */
export function formatarData(iso: string): string {
  return format(dataLocal(iso), "dd/MM/yyyy");
}

/** "24 e 25 de abr. de 2027", "30 de abr. a 2 de mai. de 2027", "13 de set. de 2026". */
export function formatarPeriodo(inicioIso: string, fimIso: string): string {
  const inicio = dataLocal(inicioIso);
  const fim = dataLocal(fimIso);
  const mesAno = (d: Date) => format(d, "MMM 'de' yyyy", { locale: ptBR });

  if (differenceInCalendarDays(fim, inicio) === 0) return `${format(inicio, "d")} de ${mesAno(inicio)}`;
  if (isSameMonth(inicio, fim)) {
    const ligacao = differenceInCalendarDays(fim, inicio) === 1 ? "e" : "a";
    return `${format(inicio, "d")} ${ligacao} ${format(fim, "d")} de ${mesAno(fim)}`;
  }
  if (isSameYear(inicio, fim)) {
    return `${format(inicio, "d 'de' MMM", { locale: ptBR })} a ${format(fim, "d 'de' MMM", { locale: ptBR })} de ${format(fim, "yyyy")}`;
  }
  return `${formatarData(inicioIso)} a ${formatarData(fimIso)}`;
}

/** Dias até o início: negativo se já começou. */
export function diasAte(iso: string, hoje = new Date()): number {
  return differenceInCalendarDays(dataLocal(iso), hoje);
}

/** "hoje", "amanhã", "ontem", "em 5 dias", "há 3 dias". */
export function prazoRelativo(iso: string, hoje = new Date()): string {
  const d = diasAte(iso, hoje);
  if (d === 0) return "hoje";
  if (d === 1) return "amanhã";
  if (d === -1) return "ontem";
  return d > 0 ? `em ${d} dias` : `há ${-d} dias`;
}
