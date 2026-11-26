/**
 * Cores de identidade (avatares e empresas sem logo): o nome escolhe sempre o mesmo
 * tom. D19: tons pastel sólidos com texto escuro, iguais nos dois temas (como no
 * protótipo aprovado); o contraste do texto passa AA em todos.
 */
const TONS = [
  "bg-indigo-200 text-zinc-900",
  "bg-pink-200 text-zinc-900",
  "bg-green-200 text-zinc-900",
  "bg-amber-200 text-zinc-900",
  "bg-cyan-200 text-zinc-900",
  "bg-violet-200 text-zinc-900",
  "bg-sky-200 text-zinc-900",
  "bg-lime-200 text-zinc-900",
];

export function tomDoNome(nome: string): string {
  let soma = 0;
  for (const c of nome) soma = (soma * 31 + c.charCodeAt(0)) % 9973;
  return TONS[soma % TONS.length];
}
