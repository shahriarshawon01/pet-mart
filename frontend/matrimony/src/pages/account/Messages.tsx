import { useEffect, useRef, useState, type FormEvent } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { ArrowLeft, MessageCircle, Send } from 'lucide-react';
import { api, errorCode, errorMessage } from '@/lib/api';
import type { ProfileCard as Card } from '@/lib/types';
import { ago, date } from '@/lib/format';
import { useTitle } from '@/hooks/useTitle';
import { Button } from '@/components/ui/Button';
import { EmptyState, ErrorState, Skeleton } from '@/components/ui/Card';
import { Avatar } from '@/components/profile/ProfileCard';
import { toast } from 'sonner';

interface Conversation { id: number; profile: Card | null; last_message_at: string; unread: number }
interface Message { id: number; mine: boolean; body: string; read_at: string | null; created_at: string }

export default function Messages() {
  useTitle('Messages');
  const qc = useQueryClient();
  const [params, setParams] = useSearchParams();
  const to = params.get('to');
  const list = useQuery({ queryKey: ['conversations'], queryFn: () => api.get<Conversation[]>('/conversations').then((r) => r.data), refetchInterval: 30_000 });
  const active = list.data?.find((c) => (to ? c.profile?.code === to : String(c.id) === params.get('c')));
  const code = active?.profile?.code || to;

  const thread = useQuery({ queryKey: ['messages', active?.id], queryFn: () => api.get<Message[]>(`/conversations/${active!.id}/messages`).then((r) => r.data), enabled: !!active, refetchInterval: 10_000 });
  const [body, setBody] = useState('');
  const [sending, setSending] = useState(false);
  const end = useRef<HTMLDivElement>(null);
  useEffect(() => { end.current?.scrollIntoView({ block: 'end' }); }, [thread.data?.length]);
  useEffect(() => { if (thread.isSuccess) qc.invalidateQueries({ queryKey: ['conversations'] }); }, [thread.isSuccess, thread.dataUpdatedAt, qc]);

  const send = async (e: FormEvent) => {
    e.preventDefault();
    if (!code || !body.trim()) return;
    setSending(true);
    try {
      const r = await api.post<{ conversation_id: number }>(`/profiles/${code}/messages`, { body: body.trim() });
      setBody('');
      await qc.invalidateQueries({ queryKey: ['conversations'] });
      await qc.invalidateQueries({ queryKey: ['messages'] });
      if (!active) setParams({ c: String(r.data.conversation_id) });
    } catch (err) {
      toast.error(errorMessage(err), errorCode(err) === 'QUOTA_EXCEEDED' ? { action: { label: 'See plans', onClick: () => (window.location.href = '/plans') } } : undefined);
    } finally { setSending(false); }
  };

  const open = !!code;
  return (
    <div className="grid h-[calc(100vh-13rem)] min-h-[28rem] overflow-hidden rounded-[var(--radius-md)] border border-border bg-white md:grid-cols-[300px_1fr] lg:h-[calc(100vh-8rem)]">
      <aside className={`min-h-0 overflow-y-auto border-r border-border ${open ? 'hidden md:block' : ''}`}>
        <h1 className="sticky top-0 border-b border-border bg-white px-4 py-3 text-lg font-bold">Messages</h1>
        {list.isError ? <div className="p-4"><ErrorState onRetry={() => list.refetch()} /></div> : list.isLoading ? <div className="space-y-2 p-4"><Skeleton className="h-14" /><Skeleton className="h-14" /></div>
          : !list.data?.length ? <p className="p-4 text-sm text-muted">No conversations yet. You can message members who accepted your interest (or whose interest you accepted).</p>
          : list.data.map((c) => (
            <button key={c.id} onClick={() => setParams({ c: String(c.id) })} className={`flex w-full items-center gap-3 border-b border-border px-4 py-3 text-left hover:bg-zinc-50 ${active?.id === c.id ? 'bg-primary-soft' : ''}`}>
              {c.profile ? <Avatar p={c.profile} className="h-11 w-11 shrink-0 rounded-full" /> : <span className="h-11 w-11 shrink-0 rounded-full bg-zinc-200" />}
              <span className="min-w-0 flex-1"><span className="block truncate font-semibold">{c.profile?.name || 'Deleted profile'}</span><span className="text-xs text-muted">{ago(c.last_message_at)}</span></span>
              {c.unread > 0 && <span className="grid h-6 min-w-6 place-items-center rounded-full bg-primary px-1.5 text-xs font-bold text-white">{c.unread}</span>}
            </button>
          ))}
      </aside>
      <section className={`flex min-h-0 flex-col ${open ? '' : 'hidden md:flex'}`}>
        {!open ? <div className="m-auto p-6"><EmptyState icon={<MessageCircle size={24} />} title="Pick a conversation" /></div> : (
          <>
            <header className="flex items-center gap-3 border-b border-border px-3 py-2.5">
              <button onClick={() => setParams({})} className="grid h-10 w-10 place-items-center rounded-full hover:bg-zinc-100 md:hidden" aria-label="Back"><ArrowLeft size={20} /></button>
              <Link to={`/profile/${code}`} className="font-bold hover:text-primary">{active?.profile?.name || code}</Link>
            </header>
            <div className="min-h-0 flex-1 space-y-2 overflow-y-auto bg-background p-4">
              {thread.isLoading && <Skeleton className="h-20" />}
              {!active && <p className="text-center text-sm text-muted">Say salam and introduce yourself or your family.</p>}
              {thread.data?.map((m) => (
                <div key={m.id} className={`flex ${m.mine ? 'justify-end' : 'justify-start'}`}>
                  <div className={`max-w-[80%] rounded-2xl px-3.5 py-2 text-sm ${m.mine ? 'rounded-br-sm bg-primary text-white' : 'rounded-bl-sm bg-white ring-1 ring-border'}`}>
                    <p className="whitespace-pre-line break-words">{m.body}</p>
                    <p className={`mt-0.5 text-[10px] ${m.mine ? 'text-white/70' : 'text-muted'}`}>{date(m.created_at, true)}{m.mine && m.read_at && ' · Seen'}</p>
                  </div>
                </div>
              ))}
              <div ref={end} />
            </div>
            <form onSubmit={send} className="flex gap-2 border-t border-border p-3">
              <label htmlFor="msg" className="sr-only">Message</label>
              <input id="msg" value={body} onChange={(e) => setBody(e.target.value)} maxLength={2000} placeholder="Write a message…" className="min-h-11 flex-1 rounded-full border border-border px-4 text-[15px] focus:border-primary focus:outline-none" />
              <Button type="submit" loading={sending} disabled={!body.trim()} className="rounded-full" aria-label="Send"><Send size={18} /></Button>
            </form>
          </>
        )}
      </section>
    </div>
  );
}
