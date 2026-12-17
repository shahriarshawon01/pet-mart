import { useQuery } from '@tanstack/react-query';
import { api } from '@/lib/api';
import type { Entitlement } from '@/lib/types';
import { date, label, money } from '@/lib/format';
import { useTitle } from '@/hooks/useTitle';
import { PageTitle } from '@/components/ui/Container';
import { Button } from '@/components/ui/Button';
import { Badge, ErrorState, Section, Skeleton, statusTone } from '@/components/ui/Card';

interface Sub { plan: string | null; code: string | null; paid: boolean; packs: { name: string; added_at: string }[]; starts_at: string | null; ends_at: string | null; features: Record<string, Entitlement> }
interface Order { invoice_no: string; plan: string | null; amount: number; currency: string; status: string; created_at: string; paid_at: string | null; payments: { method: string | null; transaction_id: string; status: string; rejection_reason: string | null }[] }

export default function MyPlan() {
  useTitle('My plan');
  const sub = useQuery({ queryKey: ['subscription'], queryFn: () => api.get<Sub>('/subscription').then((r) => r.data) });
  const orders = useQuery({ queryKey: ['orders'], queryFn: () => api.get<Order[]>('/orders').then((r) => r.data) });

  return (
    <div className="space-y-5">
      <PageTitle title="My plan" action={<Button to="/plans">Upgrade</Button>} />
      {sub.isError ? <ErrorState onRetry={() => sub.refetch()} /> : sub.isLoading ? <Skeleton className="h-48" /> : sub.data && (
        <Section title={<>{sub.data.plan || 'Free'} <span className="text-sm font-normal text-muted">{sub.data.ends_at ? `· valid until ${date(sub.data.ends_at)}` : '· no expiry'}</span></>}>
          <ul className="grid gap-4 sm:grid-cols-2">
            {Object.entries(sub.data.features).map(([key, f]) => (
              <li key={key} className="rounded-xl bg-zinc-50 p-4">
                <div className="flex justify-between text-sm"><span className="font-semibold">{label(key)}</span><span className="text-muted">{f.type === 'boolean' ? 'Included' : f.quota === null ? 'Unlimited' : `${f.used} / ${f.quota} used`}</span></div>
                {f.type === 'quota' && f.quota !== null && <div className="mt-2 h-2 overflow-hidden rounded-full bg-zinc-200"><div className="h-full bg-primary" style={{ width: `${Math.min(100, (f.used / Math.max(1, f.quota)) * 100)}%` }} /></div>}
              </li>
            ))}
            {!Object.keys(sub.data.features).length && <li className="text-sm text-muted">No features on this plan.</li>}
          </ul>
          {!!sub.data.packs?.length && (
            <p className="mt-4 text-sm text-muted">Added to this plan: {sub.data.packs.map((p) => `${p.name} (${date(p.added_at)})`).join(', ')}</p>
          )}
          {sub.data.paid && <p className="mt-4 text-sm text-muted">Buying a plan before this one ends keeps your remaining days and unused credits. <Button size="sm" variant="ghost" to="/plans">Add extra views</Button></p>}
        </Section>
      )}
      <Section title="Payments and invoices">
        {orders.isLoading ? <Skeleton className="h-24" /> : !orders.data?.length ? <p className="text-sm text-muted">No payments yet.</p> : (
          <ul className="divide-y divide-border">
            {orders.data.map((o) => (
              <li key={o.invoice_no} className="flex flex-wrap items-start justify-between gap-2 py-3 text-sm">
                <div><p className="font-semibold">{o.plan} · {money(o.amount, o.currency)}</p><p className="text-muted">{o.invoice_no} · {date(o.created_at)}</p>
                  {o.payments.map((p) => <p key={p.transaction_id} className="text-xs text-muted">{p.method} · TrxID {p.transaction_id}{p.rejection_reason && <span className="text-red-600"> · {p.rejection_reason}</span>}</p>)}
                </div>
                <Badge tone={statusTone(o.status)}>{o.status === 'pending' ? 'Being verified' : label(o.status)}</Badge>
              </li>
            ))}
          </ul>
        )}
      </Section>
    </div>
  );
}
