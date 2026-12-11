import type { HTMLAttributes, ReactNode } from 'react';

export function Card({ className = '', ...rest }: HTMLAttributes<HTMLDivElement>) {
  return <div className={`rounded-[var(--radius-md)] border border-border bg-surface shadow-[var(--shadow-sm)] ${className}`} {...rest} />;
}

export function Section({ title, action, children, className = '' }: { title: ReactNode; action?: ReactNode; children: ReactNode; className?: string }) {
  return (
    <Card className={`p-4 sm:p-6 ${className}`}>
      <div className="mb-4 flex items-center justify-between gap-3">
        <h2 className="text-lg font-bold text-ink">{title}</h2>
        {action}
      </div>
      {children}
    </Card>
  );
}

const badgeTones = {
  neutral: 'bg-zinc-100 text-zinc-700', primary: 'bg-primary-soft text-primary', success: 'bg-emerald-50 text-emerald-700',
  warning: 'bg-amber-50 text-amber-700', danger: 'bg-red-50 text-red-700', dark: 'bg-ink text-white',
};
export function Badge({ tone = 'neutral', children, className = '' }: { tone?: keyof typeof badgeTones; children: ReactNode; className?: string }) {
  return <span className={`inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold ${badgeTones[tone]} ${className}`}>{children}</span>;
}

export const statusTone = (s?: string): keyof typeof badgeTones =>
  ({ active: 'success', approved: 'success', accepted: 'success', paid: 'success', pending: 'warning', draft: 'neutral', rejected: 'danger', declined: 'danger', cancelled: 'danger', suspended: 'danger', hidden: 'dark', expired: 'neutral', withdrawn: 'neutral' } as const)[s as 'active'] ?? 'neutral';

export function Skeleton({ className = '' }: { className?: string }) {
  return <div className={`animate-pulse rounded-lg bg-zinc-200/70 ${className}`} />;
}

export function EmptyState({ icon, title, text, action }: { icon?: ReactNode; title: string; text?: string; action?: ReactNode }) {
  return (
    <div className="flex flex-col items-center justify-center rounded-[var(--radius-md)] border border-dashed border-border bg-white px-6 py-14 text-center">
      {icon && <div className="mb-3 grid h-14 w-14 place-items-center rounded-full bg-primary-soft text-primary">{icon}</div>}
      <h3 className="text-base font-bold text-ink">{title}</h3>
      {text && <p className="mt-1 max-w-sm text-sm text-muted">{text}</p>}
      {action && <div className="mt-5">{action}</div>}
    </div>
  );
}

export function ErrorState({ text = 'Could not load this page.', onRetry }: { text?: string; onRetry?: () => void }) {
  return (
    <div className="rounded-[var(--radius-md)] border border-red-200 bg-red-50 px-5 py-8 text-center text-sm text-red-700">
      <p>{text}</p>
      {onRetry && <button onClick={onRetry} className="mt-3 font-semibold underline">Try again</button>}
    </div>
  );
}
