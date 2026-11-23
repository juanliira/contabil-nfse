/**
 * Cores de identidade (logos sem imagem e avatares), como os logos coloridos da
 * Finwold: o nome escolhe sempre o mesmo tom. O laranja da marca fica de fora
 * (é dos botões). Texto -700/-300 sobre fundo claro/escuro passa AA.
 */
const TONS = [
  "bg-sky-100 text-sky-800 dark:bg-sky-500/15 dark:text-sky-300",
  "bg-violet-100 text-violet-800 dark:bg-violet-500/15 dark:text-violet-300",
  "bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300",
  "bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300",
  "bg-rose-100 text-rose-800 dark:bg-rose-500/15 dark:text-rose-300",
  "bg-teal-100 text-teal-800 dark:bg-teal-500/15 dark:text-teal-300",
  "bg-indigo-100 text-indigo-800 dark:bg-indigo-500/15 dark:text-indigo-300",
  "bg-lime-100 text-lime-800 dark:bg-lime-500/15 dark:text-lime-300",
];

export function tomDoNome(nome: string): string {
  let soma = 0;
  for (const c of nome) soma = (soma * 31 + c.charCodeAt(0)) % 9973;
  return TONS[soma % TONS.length];
}
