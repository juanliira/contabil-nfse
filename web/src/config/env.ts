// Tipos das variáveis em `src/vite-env.d.ts`.
export const env = {
  apiUrl: import.meta.env.VITE_API_URL || "http://localhost:8064",
  apiTimeout: Number(import.meta.env.VITE_API_TIMEOUT) || 30000,
  isDevelopment: import.meta.env.VITE_ENV === "development",
  isProduction: import.meta.env.VITE_ENV === "production",
} as const;
