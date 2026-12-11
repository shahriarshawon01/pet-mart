import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { HeartHandshake } from 'lucide-react';
import { toast } from 'sonner';
import { api, errorMessage, type Envelope } from '@/lib/api';
import { date } from '@/lib/format';
import { useAuth } from '@/context/AuthContext';
import { useTitle } from '@/hooks/useTitle';
import { Container, PageTitle } from '@/components/ui/Container';
import { Button } from '@/components/ui/Button';
import { EmptyState, ErrorState, Skeleton } from '@/components/ui/Card';
import { Checkbox, Input, Textarea } from '@/components/ui/Field';
import { Modal } from '@/components/ui/Modal';
import { Pagination } from '@/components/ui/Pagination';

interface Story { id: number; title: string; story: string; photo: string | null; published_at: string }

export default function Stories() {
  useTitle('Success stories');
  const { me } = useAuth();
  const [page, setPage] = useState(1);
  const [open, setOpen] = useState(false);
  const [f, setF] = useState({ title: '', story: '', partner_code: '', consent_given: false });
  const [photo, setPhoto] = useState<File | null>(null);
  const [busy, setBusy] = useState(false);
  const q = useQuery({ queryKey: ['stories', page], queryFn: () => api.get<Story[]>('/stories', { page }) as Promise<Envelope<Story[]>> });

  const submit = async () => {
    const fd = new FormData();
    fd.append('title', f.title); fd.append('story', f.story); fd.append('consent_given', f.consent_given ? '1' : '0');
    if (f.partner_code) fd.append('partner_code', f.partner_code.toUpperCase());
    if (photo) fd.append('photo', photo);
    setBusy(true);
    try { const r = await api.post('/stories', fd); toast.success(r.message || 'Thank you!'); setOpen(false); }
    catch (err) { toast.error(errorMessage(err)); }
    finally { setBusy(false); }
  };

  return (
    <Container className="py-8 sm:py-12">
      <PageTitle title="Success stories" text="Couples who met here, shared with their permission." action={me?.profile && <Button variant="outline" onClick={() => setOpen(true)}>Share your story</Button>} />
      {q.isError ? <ErrorState onRetry={() => q.refetch()} /> : q.isLoading ? <div className="grid gap-5 md:grid-cols-3"><Skeleton className="h-72" /><Skeleton className="h-72" /><Skeleton className="h-72" /></div>
        : !q.data?.data.length ? <EmptyState icon={<HeartHandshake size={24} />} title="Stories coming soon" text="When couples share their story, it will appear here." />
        : (
          <div className="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            {q.data.data.map((s) => (
              <article key={s.id} className="overflow-hidden rounded-[var(--radius-md)] border border-border bg-white">
                {s.photo && <img src={s.photo} alt="" loading="lazy" className="aspect-video w-full object-cover" />}
                <div className="p-5"><h2 className="font-bold">{s.title}</h2><p className="mt-1 text-xs text-muted">{date(s.published_at)}</p><p className="mt-3 line-clamp-6 whitespace-pre-line text-sm text-ink/85">{s.story}</p></div>
              </article>
            ))}
          </div>
        )}
      {q.data?.meta && <Pagination page={q.data.meta.current_page} last={q.data.meta.last_page} onChange={setPage} />}

      <Modal open={open} onClose={() => setOpen(false)} title="Share your story" footer={<Button loading={busy} disabled={!f.consent_given || f.story.length < 30 || !f.title} onClick={submit}>Submit</Button>}>
        <div className="space-y-4">
          <Input label="Title" required maxLength={150} value={f.title} onChange={(e) => setF({ ...f, title: e.target.value })} />
          <Textarea label="Your story" required minLength={30} maxLength={5000} value={f.story} onChange={(e) => setF({ ...f, story: e.target.value })} hint="At least 30 characters." />
          <Input label="Partner's profile ID (optional)" placeholder="e.g. MB-000123" value={f.partner_code} onChange={(e) => setF({ ...f, partner_code: e.target.value })} />
          <label className="block text-sm"><span className="mb-1.5 block font-semibold">Photo (optional)</span><input type="file" accept="image/jpeg,image/png,image/webp" onChange={(e) => setPhoto(e.target.files?.[0] || null)} /></label>
          <Checkbox label="We both agree to publish this story and photo on the site." checked={f.consent_given} onChange={(e) => setF({ ...f, consent_given: e.target.checked })} />
        </div>
      </Modal>
    </Container>
  );
}
