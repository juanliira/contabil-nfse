import { differenceInCalendarDays, format, formatDistanceToNowStrict, isToday, isYesterday } from "date-fns";
import { ptBR } from "date-fns/locale";

const moeda = new Intl.NumberFormat("pt-BR", { style: "currency", currency: "BRL", maximumFractionDigits: 0 });
const compacto = new Intl.NumberFormat("pt-BR", { notation: "compact", maximumFractionDigits: 1 });

export function formatarMoeda(valor: number): string {
  return moeda.format(valor);
}

/** R$ 650 mil · R$ 1,2 mi · R$ 3.200 (aluguel fica por extenso). */
export function formatarMoedaCurta(valor: number): string {
  if (valor < 10_000) return moeda.format(valor);
  return `R$ ${compacto.format(valor)}`;
}

export function iniciais(nome: string): string {
  // Só palavras que começam com letra: "Paula Ribeiro (demo)" vira PR, não P(.
  const partes = nome.trim().split(/\s+/).filter((p) => /^\p{L}/u.test(p));
  if (partes.length === 0) return nome.slice(0, 2).toUpperCase();
  return (partes.length >= 2 ? `${partes[0][0]}${partes[partes.length - 1][0]}` : partes[0].slice(0, 2)).toUpperCase();
}

export function primeiroNome(nome: string): string {
  return nome.trim().split(/\s+/)[0] ?? nome;
}

/** "14:32" hoje, "ontem", "seg", "12/10". Como na lista do WhatsApp. */
export function horaCurta(iso: string): string {
  const data = new Date(iso);
  if (isToday(data)) return format(data, "HH:mm");
  if (isYesterday(data)) return "ontem";
  if (Math.abs(differenceInCalendarDays(new Date(), data)) < 7) return format(data, "EEE", { locale: ptBR });
  return format(data, "dd/MM");
}

export function haQuantoTempo(iso: string): string {
  return formatDistanceToNowStrict(new Date(iso), { locale: ptBR, addSuffix: true });
}

export function capitalizar(texto: string): string {
  return texto.charAt(0).toUpperCase() + texto.slice(1);
}

/** "Sexta-feira, 6 de novembro". */
export function dataExtensa(iso: string): string {
  return capitalizar(format(new Date(iso), "EEEE, d 'de' MMMM", { locale: ptBR }));
}

/** "2 min", "3 h", "ontem", "12/10": para espaços apertados. */
export function tempoCurto(iso: string): string {
  const minutos = Math.round((Date.now() - new Date(iso).getTime()) / 60_000);
  if (minutos < 1) return "agora";
  if (minutos < 60) return `${minutos} min`;
  if (minutos < 24 * 60) return `${Math.round(minutos / 60)} h`;
  return horaCurta(iso);
}

export function hora(iso: string): string {
  return format(new Date(iso), "HH:mm");
}

export function saudacao(agora = new Date()): string {
  const h = agora.getHours();
  if (h < 12) return "Bom dia";
  if (h < 18) return "Boa tarde";
  return "Boa noite";
}
