import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Trash2 } from 'lucide-react';
import { toast } from 'sonner';
import { api, errorMessage } from '@/lib/api';
import { label } from '@/lib/format';
import { useAuth } from '@/context/AuthContext';
import { useTitle } from '@/hooks/useTitle';
import { PageTitle } from '@/components/ui/Container';
import { Button } from '@/components/ui/Button';
import { Section, Skeleton } from '@/components/ui/Card';
import { Textarea } from '@/components/ui/Field';
import { Modal } from '@/components/ui/Modal';

type Prefs = Record<string, Record<'sms' | 'push' | 'in_app', boolean>>;
interface Saved { id: number; name: string; filters: Record<string, unknown>; alert_enabled: boolean }

const VISIBILITY = [
  // Visitors and free members always see a blurred photo. 'all' (older setting) now works the same as 'members'.
  { value: 'members', t: 'Paid members', d: 'Members with a paid plan, and members you are connected with. Everyone else sees it blurred.' },
  { value: 'accepted', t: 'Accepted only', d: 'Only members whose interest you accepted (or who accepted yours).' },
] as const;

function toQuery(f: Record<string, unknown>) {
  const p = new URLSearchParams();
  Object.entries(f).forEach(([k, v]) => { if (Array.isArray(v)) { if (v.length) p.set(k, v.join(',')); } else if (v !== null && v !== undefined && v !== '') p.set(k, v === true ? '1' : String(v)); });
  return p.toString();
}

export default function Settings() {
  useTitle('Settings');
  const { me, refresh, logout } = useAuth();
  const qc = useQueryClient();
  const navigate = useNavigate();
  const p = me?.profile;
  const [busy, setBusy] = useState('');
  const [delOpen, setDelOpen] = useState(false);
  const [reason, setReason] = useState('');
  const prefs = useQuery({ queryKey: ['notification-prefs'], queryFn: () => api.get<Prefs>('/notification-preferences').then((r) => r.data) });
  const saved = useQuery({ queryKey: ['saved-searches'], queryFn: () => api.get<Saved[]>('/saved-searches').then((r) => r.data), enabled: !!p });

  const run = async (key: string, fn: () => Promise<{ message?: string }>, after?: () => unknown) => {
    setBusy(key);
    try { const r = await fn(); toast.success(r.message || 'Saved.'); await after?.(); }
    catch (err) { toast.error(errorMessage(err)); }
    finally { setBusy(''); }
  };

  const togglePref = (event: string, channel: 'sms' | 'push' | 'in_app', enabled: boolean) =>
    run(`${event}.${channel}`, () => api.put('/notification-preferences', { preferences: [{ event, channel, enabled }] }), () => qc.invalidateQueries({ queryKey: ['notification-prefs'] }));

  return (
    <div className="space-y-5">
      <PageTitle title="Settings" />

      {p && (
        <Section title="Photo privacy">
          <div className="grid gap-3 sm:grid-cols-3">
            {VISIBILITY.map((v) => (
              <button key={v.value} disabled={!!busy} onClick={() => run('vis', () => api.put('/profile/settings', { photo_visibility: v.value }), refresh)}
                className={`rounded-xl border p-4 text-left ${(p.photo_visibility === 'all' ? 'members' : p.photo_visibility) === v.value ? 'border-primary bg-primary-soft' : 'border-border hover:bg-zinc-50'}`}>
                <p className="font-semibold">{v.t}</p><p className="mt-1 text-sm text-muted">{v.d}</p>
              </button>
            ))}
          </div>
        </Section>
      )}

      {p && (p.status === 'active' || p.status === 'hidden') && (
        <Section title="Profile visibility">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <p className="text-sm text-muted">{p.status === 'hidden' ? 'Your profile is hidden from search. Members you already talk to can still message you.' : 'Your profile appears in search. Hide it if you are taking a break.'}</p>
            <Button variant="outline" loading={busy === 'hide'} onClick={() => run('hide', () => api.put('/profile/settings', { hidden: p.status !== 'hidden' }), refresh)}>{p.status === 'hidden' ? 'Show my profile' : 'Hide my profile'}</Button>
          </div>
        </Section>
      )}

      {p && (
        <Section title="Saved searches">
          {saved.isLoading ? <Skeleton className="h-16" /> : !saved.data?.length ? <p className="text-sm text-muted">Use “Save” on the search page to keep a search here.</p> : (
            <ul className="divide-y divide-border">
              {saved.data.map((s) => (
                <li key={s.id} className="flex items-center justify-between gap-3 py-2.5">
                  <button onClick={() => navigate(`/search?${toQuery(s.filters)}`)} className="font-semibold hover:text-primary">{s.name}</button>
                  <button onClick={() => run(`ss${s.id}`, () => api.del(`/saved-searches/${s.id}`), () => qc.invalidateQueries({ queryKey: ['saved-searches'] }))} className="grid h-10 w-10 place-items-center rounded-lg text-red-600 hover:bg-red-50" aria-label={`Delete ${s.name}`}><Trash2 size={16} /></button>
                </li>
              ))}
            </ul>
          )}
        </Section>
      )}

      <Section title="Notifications">
        {prefs.isLoading ? <Skeleton className="h-40" /> : prefs.data && (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[420px] text-sm">
              <thead><tr className="text-left text-muted"><th className="py-2 font-semibold">Event</th>{(['sms', 'push', 'in_app'] as const).map((c) => <th key={c} className="py-2 text-center font-semibold">{c === 'in_app' ? 'In app' : c.toUpperCase()}</th>)}</tr></thead>
              <tbody className="divide-y divide-border">
                {Object.entries(prefs.data).map(([event, ch]) => (
                  <tr key={event}><td className="py-2.5">{label(event)}</td>
                    {(['sms', 'push', 'in_app'] as const).map((c) => <td key={c} className="text-center"><input type="checkbox" aria-label={`${label(event)} by ${c}`} className="h-5 w-5 accent-primary" checked={ch[c]} disabled={busy === `${event}.${c}`} onChange={(e) => togglePref(event, c, e.target.checked)} /></td>)}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Section>

      <Section title="Account">
        <div className="flex flex-wrap gap-3">
          <Button variant="outline" onClick={async () => { await logout(); navigate('/'); }}>Log out</Button>
          <Button variant="ghost" className="text-red-600" onClick={() => setDelOpen(true)}>Delete my account</Button>
        </div>
      </Section>

      <Modal open={delOpen} onClose={() => setDelOpen(false)} title="Delete account"
        footer={<Button variant="danger" loading={busy === 'del'} onClick={() => run('del', () => api.post('/account/delete-request', { reason: reason || null }), () => setDelOpen(false))}>Request deletion</Button>}>
        <p className="mb-4 text-sm text-muted">Your profile will be removed within 7 days. Payment records are kept as required by law.</p>
        <Textarea label="Reason (optional)" maxLength={500} value={reason} onChange={(e) => setReason(e.target.value)} />
      </Modal>
    </div>
  );
}
