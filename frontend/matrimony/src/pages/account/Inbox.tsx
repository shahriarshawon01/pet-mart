import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Heart, Phone } from 'lucide-react';
import { api, type Envelope } from '@/lib/api';
import type { ProfileCard as Card } from '@/lib/types';
import { ago, label } from '@/lib/format';
import { useTitle } from '@/hooks/useTitle';
import { useProfileAction } from '@/hooks/useProfileActions';
import { PageTitle } from '@/components/ui/Container';
import { Button } from '@/components/ui/Button';
import { Badge, EmptyState, ErrorState, statusTone } from '@/components/ui/Card';
import { Pagination } from '@/components/ui/Pagination';
import { ProfileCard, CardGridSkeleton } from '@/components/profile/ProfileCard';

interface Row { id: number; status: string; message?: string | null; created_at: string; profile: Card | null }

/** Shared page for interests and contact requests: received/sent tabs, cards, and the allowed actions. */
function Inbox({ kind }: { kind: 'interests' | 'contact-requests' }) {
  const isInterest = kind === 'interests';
  useTitle(isInterest ? 'Interests' : 'Contact requests');
  const [box, setBox] = useState<'received' | 'sent'>('received');
  const [page, setPage] = useState(1);
  const q = useQuery({ queryKey: [kind, box, page], queryFn: () => api.get<Row[]>(`/${kind}`, { box, page }) as Promise<Envelope<Row[]>> });
  const act = useProfileAction(({ id, action }: { id: number; action: string }) => api.post(`/${kind}/${id}/${action}`), [[kind]]);

  const buttons = (r: Row) => {
    if (r.status !== 'pending') return null;
    const busy = act.isPending && act.variables?.id === r.id;
    if (box === 'sent') return isInterest ? <Button size="sm" variant="outline" block loading={busy} onClick={() => act.mutate({ id: r.id, action: 'withdraw' })}>Withdraw</Button> : null;
    const [yes, no] = isInterest ? ['accept', 'decline'] : ['approve', 'decline'];
    return <div className="grid grid-cols-2 gap-2"><Button size="sm" loading={busy} onClick={() => act.mutate({ id: r.id, action: yes })}>{label(yes)}</Button><Button size="sm" variant="outline" disabled={busy} onClick={() => act.mutate({ id: r.id, action: no })}>Decline</Button></div>;
  };

  return (
    <div>
      <PageTitle title={isInterest ? 'Interests' : 'Contact requests'} text={isInterest ? 'Accepting an interest lets you both chat (on a plan with chat).' : 'Approving shares your contact details (or your guardian’s) with that member.'} />
      <div className="mb-5 inline-flex rounded-lg bg-white p-1 ring-1 ring-border" role="tablist">
        {(['received', 'sent'] as const).map((b) => <button key={b} role="tab" aria-selected={box === b} onClick={() => { setBox(b); setPage(1); }} className={`min-h-10 rounded-md px-5 text-sm font-semibold ${box === b ? 'bg-ink text-white' : 'text-ink'}`}>{label(b)}</button>)}
      </div>
      {q.isError ? <ErrorState onRetry={() => q.refetch()} /> : q.isLoading ? <CardGridSkeleton n={4} /> : !q.data?.data.length ? (
        <EmptyState icon={isInterest ? <Heart size={24} /> : <Phone size={24} />} title={`No ${box} ${isInterest ? 'interests' : 'requests'} yet`} action={<Button to="/search" variant="outline">Search profiles</Button>} />
      ) : (
        <div className="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4">
          {q.data.data.map((r) => r.profile ? (
            <ProfileCard key={r.id} p={r.profile} footer={
              <div className="space-y-2">
                <div className="flex items-center justify-between gap-2"><Badge tone={statusTone(r.status)}>{label(r.status)}</Badge><span className="text-xs text-muted">{ago(r.created_at)}</span></div>
                {r.message && <p className="line-clamp-3 rounded-lg bg-zinc-50 p-2 text-xs text-ink/80">“{r.message}”</p>}
                {buttons(r)}
              </div>
            } />
          ) : null)}
        </div>
      )}
      {q.data?.meta && <Pagination page={q.data.meta.current_page} last={q.data.meta.last_page} onChange={setPage} />}
    </div>
  );
}

export const Interests = () => <Inbox kind="interests" />;
export const ContactRequests = () => <Inbox kind="contact-requests" />;
