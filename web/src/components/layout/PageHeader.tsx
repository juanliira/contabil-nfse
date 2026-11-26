import type { ReactNode } from "react";

interface PageHeaderProps {
  title: string;
  subtitle?: string;
  /** Rótulo curto acima do título (ex.: "Empresa", o CNPJ): diz o que a página é. */
  eyebrow?: ReactNode;
  actions?: ReactNode;
}

export function PageHeader({ title, subtitle, eyebrow, actions }: PageHeaderProps) {
  return (
    <div className="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
      <div className="min-w-0">
        {eyebrow && <p className="mb-1.5 text-[13px] text-muted-foreground">{eyebrow}</p>}
        <h1 className="text-[24px] font-semibold leading-tight tracking-[-0.02em] text-foreground lg:text-[28px]">{title}</h1>
        {subtitle && <p className="mt-1.5 max-w-prose text-[14.5px] text-muted-foreground">{subtitle}</p>}
      </div>
      {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
    </div>
  );
}
