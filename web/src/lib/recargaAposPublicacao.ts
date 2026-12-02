/**
 * Depois de uma publicação, quem estava com a página aberta ainda tem o índice antigo,
 * que aponta para pedaços de tela que não existem mais: a navegação seguinte falha com
 * "Failed to fetch dynamically imported module". O Vite avisa com `vite:preloadError`;
 * recarregar busca o índice novo (o index.html é servido com no-cache).
 *
 * Só recarrega uma vez a cada 30 s: se a falha continuar (servidor fora do ar, rede),
 * o erro segue para o ErrorBoundary em vez de entrar em laço.
 */
const CHAVE = "contabil:recarga-apos-publicacao";
const INTERVALO_MINIMO_MS = 30_000;

export function podeRecarregar(agora: number, ultimaRecarga: number | null): boolean {
  return ultimaRecarga === null || agora - ultimaRecarga >= INTERVALO_MINIMO_MS;
}

function lerUltimaRecarga(): number | null {
  try {
    const valor = Number(window.sessionStorage.getItem(CHAVE));
    return Number.isFinite(valor) && valor > 0 ? valor : null;
  } catch {
    return null;
  }
}

function marcarRecarga(agora: number): boolean {
  try {
    window.sessionStorage.setItem(CHAVE, String(agora));
    return true;
  } catch {
    // Sem como lembrar a tentativa, não recarrega: evita laço sem fim.
    return false;
  }
}

export function instalarRecargaAposPublicacao(): void {
  window.addEventListener("vite:preloadError", (evento) => {
    const agora = Date.now();
    if (!podeRecarregar(agora, lerUltimaRecarga()) || !marcarRecarga(agora)) return;
    evento.preventDefault();
    window.location.reload();
  });
}

/** Erro de carregar um pedaço da tela (versão antiga aberta ou rede caiu no meio). */
export function ehErroDeVersao(erro: Error): boolean {
  return /dynamically imported module|Importing a module script failed|Unable to preload|error loading dynamically/i.test(erro.message);
}
