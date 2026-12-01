import axios, { AxiosError } from 'axios';
import { env } from "@/config/env";

/**
 * Função auxiliar para obter valor de um cookie
 */
function getCookie(name: string): string | null {
  const value = `; ${document.cookie}`;
  const parts = value.split(`; ${name}=`);
  if (parts.length === 2) {
    return parts.pop()?.split(';').shift() || null;
  }
  return null;
}

/**
 * Instância do axios configurada para funcionar com Laravel Sanctum
 */
export const api = axios.create({
  baseURL: env.apiUrl,
  timeout: env.apiTimeout,
  withCredentials: true, // Importante para cookies do Sanctum
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'X-Requested-With': 'XMLHttpRequest', // Laravel detecta requisições AJAX
  },
});

/**
 * Nome do cookie de CSRF da API (`ValidarCsrf`): próprio, para não disputar com o
 * `XSRF-TOKEN` de outro sistema, que vale para todo o `.exemplo.com.br`.
 */
const COOKIE_XSRF = "contabil-xsrf";

/**
 * Interceptor de requisição para adicionar X-XSRF-TOKEN
 */
api.interceptors.request.use(
  (config) => {
    // Obter o token XSRF do cookie
    const xsrfToken = getCookie(COOKIE_XSRF);

    if (xsrfToken) {
      // Decodificar o token (Laravel armazena URL encoded)
      config.headers['X-XSRF-TOKEN'] = decodeURIComponent(xsrfToken);
    }

    return config;
  },
  (error) => {
    return Promise.reject(error);
  }
);

/**
 * Rotas **públicas** de auth. O 401 delas é de domínio — token de verificação,
 * de convite ou de redefinição inválido/expirado, e credencial errada no login —
 * não sessão morta. Tratá-lo como sessão morta limpava o snapshot e jogava o
 * usuário em `/login`: no caso do `verificar-email` isso tirava do ar
 * exatamente a tela que resolveria o problema (pendência 4b do RF1).
 *
 * `/api/auth/reenviar-verificacao-email` **não** entra aqui: ela exige sessão,
 * então o 401 dela é sessão morta de verdade.
 */
const ROTAS_PUBLICAS_DE_AUTH = [
  "/api/login",
  "/api/login/duas-etapas",
  "/api/auth/register",
  "/api/auth/verificar-email",
  "/api/auth/redefinir-senha",
  "/api/auth/solicitar-redefinicao-senha",
  "/api/auth/convite",
  "/api/auth/aceitar-convite",
];

/** Páginas que abrem sem login: um 401 nelas não redireciona. */
const PAGINAS_PUBLICAS = [
  "/login",
  "/cadastro",
  "/recuperar-senha",
  "/redefinir-senha",
  "/aceitar-convite",
  "/verificar-email",
  "/privacidade",
  "/termos",
];

function ehRotaPublicaDeAuth(url?: string): boolean {
  if (!url) return false;
  const caminho = url.split("?")[0];
  return ROTAS_PUBLICAS_DE_AUTH.some((rota) => caminho.endsWith(rota));
}

/**
 * Interceptor de resposta para tratamento de erros
 */
api.interceptors.response.use(
  (response) => response,
  async (error: AxiosError) => {
    // 419 = token CSRF velho (a sessão foi trocada por outra requisição no meio do caminho).
    // Renova o cookie e repete uma única vez, em vez de mostrar erro para algo que se resolve sozinho.
    const config = error.config as (typeof error.config & { _repetiuCsrf?: boolean }) | undefined;
    if (error.response?.status === 419 && config && !config._repetiuCsrf) {
      config._repetiuCsrf = true;
      await axios.get(`${env.apiUrl}/sanctum/csrf-cookie`, { withCredentials: true });
      const xsrf = getCookie(COOKIE_XSRF);
      if (xsrf) config.headers["X-XSRF-TOKEN"] = decodeURIComponent(xsrf);
      return api.request(config);
    }

    if (env.isDevelopment) {
      console.error('Erro na requisição:', {
        url: error.config?.url,
        method: error.config?.method,
        status: error.response?.status,
        message: error.message,
        data: error.response?.data,
      });
    }

    // Tratamento de 401: sessão morta → volta para o login. Exceto nas rotas
    // públicas de auth, cujo 401 é de domínio e sobe como `ApiError` para a
    // tela mostrar "token inválido ou expirado" (RF2 Tarefa 5).
    if (
      error.response?.status === 401 &&
      !ehRotaPublicaDeAuth(error.config?.url)
    ) {
      localStorage.removeItem("usuario");
      const caminho = window.location.pathname;
      if (!PAGINAS_PUBLICAS.includes(caminho)) {
        window.location.href = "/login";
      }
    }

    // 403 **não** redireciona: quem chamou é quem sabe o que fazer com a falta
    // de permissão (esconder, avisar, manter a tela). As exceções são bloqueios
    // com tela própria para resolver: e-mail não verificado e duas etapas obrigatórias.
    if (error.response?.status === 403) {
      const codigo = (error.response.data as { erro?: { codigo?: string } })?.erro
        ?.codigo;
      if (
        codigo === "EMAIL_NAO_VERIFICADO" &&
        window.location.pathname !== "/verificar-email"
      ) {
        window.location.href = "/verificar-email";
      }
      if (
        codigo === "DUAS_ETAPAS_OBRIGATORIA" &&
        window.location.pathname !== "/seguranca"
      ) {
        window.location.href = "/seguranca";
      }
    }

    return Promise.reject(error);
  }
);
