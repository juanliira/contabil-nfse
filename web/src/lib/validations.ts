import { z } from "zod";

export const emailSchema = z.string().trim().min(1, "Informe o e-mail.").email("E-mail inválido.").toLowerCase();

export const senhaSchema = z.string().min(8, "A senha deve ter no mínimo 8 caracteres.").max(100, "Senha muito longa.");

/** Telefone BR com DDD: 10 ou 11 dígitos depois de tirar a máscara. */
export const telefoneOpcionalSchema = z
  .string()
  .trim()
  .optional()
  .refine((v) => !v || /^\d{10,11}$/.test(v.replace(/\D/g, "")), "Telefone inválido. Use DDD + número.");

export function formatarTelefone(valor: string): string {
  const d = valor.replace(/\D/g, "").slice(0, 11);
  if (d.length <= 2) return d;
  if (d.length <= 6) return `(${d.slice(0, 2)}) ${d.slice(2)}`;
  if (d.length <= 10) return `(${d.slice(0, 2)}) ${d.slice(2, 6)}-${d.slice(6)}`;
  return `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`;
}

/** Dígitos verificadores do CNPJ (a API valida de novo; aqui é só UX). */
export function cnpjValido(valor: string): boolean {
  const d = valor.replace(/\D/g, "");
  if (d.length !== 14 || /^(\d)\1{13}$/.test(d)) return false;
  const digito = (base: string, pesos: number[]) => {
    const soma = pesos.reduce((total, peso, i) => total + Number(base[i]) * peso, 0);
    const resto = soma % 11;
    return resto < 2 ? 0 : 11 - resto;
  };
  const d1 = digito(d, [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]);
  const d2 = digito(d, [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]);
  return d1 === Number(d[12]) && d2 === Number(d[13]);
}

export const cnpjOpcionalSchema = z
  .string()
  .trim()
  .optional()
  .refine((v) => !v || cnpjValido(v), "CNPJ inválido.");

export function formatarCnpj(valor: string): string {
  const d = valor.replace(/\D/g, "").slice(0, 14);
  if (d.length <= 2) return d;
  if (d.length <= 5) return `${d.slice(0, 2)}.${d.slice(2)}`;
  if (d.length <= 8) return `${d.slice(0, 2)}.${d.slice(2, 5)}.${d.slice(5)}`;
  if (d.length <= 12) return `${d.slice(0, 2)}.${d.slice(2, 5)}.${d.slice(5, 8)}/${d.slice(8)}`;
  return `${d.slice(0, 2)}.${d.slice(2, 5)}.${d.slice(5, 8)}/${d.slice(8, 12)}-${d.slice(12)}`;
}

/** Código do autenticador (6 dígitos) ou de recuperação (XXXXX-XXXXX). */
export const codigoDuasEtapasSchema = z
  .string()
  .trim()
  .min(6, "Digite o código de 6 dígitos.")
  .max(20, "Código inválido.");
