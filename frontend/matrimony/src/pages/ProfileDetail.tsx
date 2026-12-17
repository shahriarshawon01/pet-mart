import { useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { Ban, Bookmark, BookmarkCheck, Download, Flag, Heart, Lock, MessageCircle, Pencil, Phone, ShieldAlert } from 'lucide-react';
import { api, errorMessage } from '@/lib/api';
import type { ProfileCard as Card, ProfileDetail as Detail } from '@/lib/types';
import { SITE_NAME, height, label } from '@/lib/format';
import { useSettings } from '@/hooks/useSettings';
import { useAuth } from '@/context/AuthContext';
import { useLookups } from '@/hooks/useLookups';
import { useTitle } from '@/hooks/useTitle';
import { actions, useProfileAction } from '@/hooks/useProfileActions';
import { Container } from '@/components/ui/Container';
import { Button } from '@/components/ui/Button';
import { Card as Box, ErrorState, Skeleton } from '@/components/ui/Card';
import { Checkbox, Select, Textarea } from '@/components/ui/Field';
import { Modal } from '@/components/ui/Modal';
import { BiodataSheet, type Row } from '@/components/profile/BiodataSheet';
import { BiodataTemplate } from '@/components/profile/BiodataTemplate';
import { PrintFrame } from '@/components/profile/PrintFrame';
import { profileGate, profileQueryKey } from '@/hooks/useOpenProfile';
import { toast } from 'sonner';

export default function ProfileDetail() {
  const { code = '' } = useParams();
  const { token, me } = useAuth();
  const navigate = useNavigate();
  const { data: lk } = useLookups();
  const [photo, setPhoto] = useState(0);
  const [interestOpen, setInterestOpen] = useState(false);
  const [note, setNote] = useState('');
  const [reportOpen, setReportOpen] = useState(false);
  const [report, setReport] = useState({ reason_id: '', note: '' });
  const [withContact, setWithContact] = useState(true);
  const [view, setView] = useState<'profile' | 'template'>('profile');
  const siteName = useSettings().site_name || SITE_NAME;

  const q = useQuery({ queryKey: profileQueryKey(code, !!token), queryFn: () => api.get<Detail>(`/profiles/${code}`).then((r) => r.data), retry: false });
  // Opened by URL without a plan (or with no views left): go to the plans page, as a card click does.
  useEffect(() => {
    const gate = q.error ? profileGate(q.error, code) : null;
    if (gate) { toast.info(gate.message); navigate(gate.to, { replace: true }); }
  }, [q.error, code, navigate]);
  const shortlist = useQuery({ queryKey: ['shortlist'], queryFn: () => api.get<Card[]>('/shortlist').then((r) => r.data), enabled: !!me?.profile });
  const p = q.data;
  useTitle(p ? `${p.name} (${p.code})` : 'Profile');

  const isOwn = me?.profile?.code === code;
  const saved = !!shortlist.data?.some((s) => s.code === code);
  const refresh = [['profile', code], ['shortlist']];
  const interest = useProfileAction(() => actions.interest(code, note || undefined), refresh);
  const contact = useProfileAction(() => actions.contact(code), refresh);
  const toggleSave = useProfileAction(() => actions.shortlist(code, !saved), refresh);
  const block = useProfileAction(() => actions.block(code, true), [['profiles']]);
  const sendReport = useProfileAction(() => actions.report(code, Number(report.reason_id), report.note || undefined));
  const needLogin = () => navigate(`/login?redirect=${encodeURIComponent(`/profile/${code}`)}`);

  if (q.isLoading) return <Container className="py-8"><div className="grid gap-6 lg:grid-cols-[360px_1fr]"><Skeleton className="aspect-[4/5]" /><div className="space-y-4"><Skeleton className="h-10 w-1/2" /><Skeleton className="h-40" /><Skeleton className="h-40" /></div></div></Container>;
  if (q.isError || !p) return <Container className="py-12"><ErrorState text={(q.error as { response?: { status?: number } })?.response?.status === 404 ? 'This profile is not available.' : errorMessage(q.error)} /></Container>;

  const photos = p.photos?.length ? p.photos : p.photo ? [p.photo] : [];
  const contactStatus = p.contact?.status;
  const own = isOwn ? me?.profile : null;

  // Owner-only sections for their own copy: partner expectations and (optionally) contact details.
  const names = (ids: number[] = [], list: { id: number; name: string }[] = []) => ids.map((id) => list.find((x) => x.id === id)?.name).filter(Boolean).join(', ');
  const pref = own?.preference;
  const c = own?.contact;
  const extra = own ? [
    {
      title: 'Partner expectations', icon: <Heart size={16} />,
      rows: [
        ['Age', pref?.age_min || pref?.age_max ? `${pref?.age_min ?? '…'} – ${pref?.age_max ?? '…'} years` : null],
        ['Height', pref?.height_min_cm || pref?.height_max_cm ? `${height(pref?.height_min_cm)} – ${height(pref?.height_max_cm)}` : null],
        ['Religion', names(pref?.religion_ids, lk?.religions)],
        ['Marital status', pref?.marital_statuses?.map(label).join(', ')],
        ['Education', names(pref?.education_level_ids, lk?.education_levels)],
        ['Other expectations', pref?.note],
      ] as Row[],
    },
    ...(withContact && c ? [{
      title: 'Contact', icon: <Phone size={16} />,
      rows: (c.show_guardian_instead
        ? [['Guardian', `${c.guardian_name ?? ''}${c.guardian_relation ? ` (${c.guardian_relation})` : ''}`], ['Guardian phone', c.guardian_phone]]
        : [['Phone', c.phone], ['Email', c.email], ['Guardian', c.guardian_name ? `${c.guardian_name}${c.guardian_relation ? ` (${c.guardian_relation})` : ''}` : null], ['Guardian phone', c.guardian_phone]]) as Row[],
    }] : []),
  ] : [];

  // "Download PDF" prints the biodata sheet only (see print styles); the title becomes the suggested file name.
  const downloadPdf = () => {
    const previous = document.title;
    document.title = `Biodata-${p.code}-${p.name}`.replace(/[^\w.-]+/g, '-');
    const restore = () => { document.title = previous; window.removeEventListener('afterprint', restore); };
    window.addEventListener('afterprint', restore);
    window.print();
  };

  const gallery = photos.length > 1 && (
    <div className="mt-2 flex gap-2 overflow-x-auto print:hidden">
      {photos.map((src, i) => <button key={src} onClick={() => setPhoto(i)} aria-label={`Photo ${i + 1}`} className={`h-14 w-12 shrink-0 overflow-hidden rounded-md ring-2 ${i === photo ? 'ring-primary' : 'ring-transparent'}`}><img src={src} alt="" className="h-full w-full object-cover" /></button>)}
    </div>
  );

  return (
    <Container className="py-6 sm:py-8 print:max-w-none print:p-0">
      <div className="mx-auto grid max-w-6xl gap-6 lg:grid-cols-[minmax(0,1fr)_300px] print:block">
        <div className="min-w-0">
          {isOwn && (
            <div className="mb-4 inline-flex rounded-xl bg-white p-1 ring-1 ring-border print:hidden" role="tablist" aria-label="Biodata view">
              {([['profile', 'Profile view'], ['template', 'Biodata template (PDF)']] as const).map(([k, t]) => (
                <button key={k} role="tab" aria-selected={view === k} onClick={() => setView(k)}
                  className={`min-h-10 rounded-lg px-4 text-sm font-semibold ${view === k ? 'bg-ink text-white' : 'text-ink hover:bg-zinc-50'}`}>{t}</button>
              ))}
            </div>
          )}
          {/* Screen: the chosen view. Print / PDF: always the decorative template (own biodata only). */}
          <PrintFrame code={p.code}>
          <div className={isOwn ? (view === 'profile' ? 'print:hidden' : 'hidden') : ''}>
            <BiodataSheet p={p} siteName={siteName} photo={photos[photo] ?? null} gallery={gallery} extra={extra} />
          </div>
          {isOwn && (
            <div className={view === 'template' ? '' : 'hidden print:block'}>
              <BiodataTemplate p={p} siteName={siteName} photo={photos[0] ?? null} birthDate={own?.basic?.birth_date} extra={extra} />
            </div>
          )}
          </PrintFrame>
        </div>

        <aside className="order-first space-y-4 lg:sticky lg:top-20 lg:order-none lg:self-start print:hidden">
          {isOwn ? (
            <Box className="space-y-3 p-4">
              <p className="text-sm font-bold">Your biodata</p>
              <p className="text-sm text-muted">Other members see this biodata without the sections marked “Only in your PDF”.</p>
              <Checkbox checked={withContact} onChange={(e) => setWithContact(e.target.checked)} label="Include my contact details in the PDF" />
              <Button block icon={<Download size={18} />} onClick={downloadPdf}>Download PDF</Button>
              <Button block variant="outline" icon={<Pencil size={16} />} to="/account/profile">Edit biodata</Button>
              <p className="text-xs text-muted">In the print window, choose <strong>Save as PDF</strong> as the destination.</p>
            </Box>
          ) : (
            <>
              <Box className="space-y-2 p-4">
                <Button block icon={<Heart size={18} />} onClick={() => (token ? setInterestOpen(true) : needLogin())}>Send interest</Button>
                {p.connected && <Button block variant="secondary" icon={<MessageCircle size={18} />} to={`/account/messages?to=${p.code}`}>Message</Button>}
                <Button block variant="outline" icon={saved ? <BookmarkCheck size={18} className="text-primary" /> : <Bookmark size={18} />} loading={toggleSave.isPending} onClick={() => (token ? toggleSave.mutate() : needLogin())}>{saved ? 'Shortlisted' : 'Shortlist'}</Button>
              </Box>
              <Box className="p-4">
                <h2 className="mb-3 flex items-center gap-2 font-bold"><Phone size={17} className="text-primary" /> Contact details</h2>
                {!token ? <div className="space-y-3"><p className="text-sm text-muted">Log in to request this member's contact details.</p><Button size="sm" onClick={needLogin}>Log in</Button></div>
                  : contactStatus === 'approved' && p.contact?.details ? (
                    <dl className="space-y-2 text-sm">
                      <div><dt className="text-muted">{p.contact.details.is_guardian ? 'Guardian' : 'Name'}</dt><dd className="font-semibold">{p.contact.details.name}{p.contact.details.relation && ` (${p.contact.details.relation})`}</dd></div>
                      {p.contact.details.phone && <div><dt className="text-muted">Phone</dt><dd><a href={`tel:${p.contact.details.phone}`} className="font-semibold text-primary underline">{p.contact.details.phone}</a></dd></div>}
                      {p.contact.details.email && <div><dt className="text-muted">Email</dt><dd className="break-all font-semibold">{p.contact.details.email}</dd></div>}
                    </dl>
                  ) : contactStatus === 'pending' ? <p className="text-sm text-muted">Your request is waiting for the member's approval.</p>
                  : contactStatus === 'declined' ? <p className="text-sm text-muted">The member declined to share contact details.</p>
                  : (
                    <div className="space-y-3">
                      <p className="flex items-start gap-2 text-sm text-muted"><Lock size={16} className="mt-0.5 shrink-0" /> Shared only after the member approves. Uses 1 contact credit.</p>
                      <Button size="sm" block variant="outline-primary" loading={contact.isPending} onClick={() => contact.mutate()}>Request contact</Button>
                    </div>
                  )}
              </Box>
              {p.photo_locked && (
                <p className="flex items-start gap-2 rounded-lg bg-zinc-100 p-3 text-sm text-muted">
                  <Lock size={16} className="mt-0.5 shrink-0" />
                  {p.photo_lock === 'private'
                    ? <span>This member shows photos only to people whose interest they have accepted. Send an interest; once they accept, the photos open.</span>
                    : <span>Photos open with a paid plan, or once you are connected. <Link to="/plans" className="font-semibold text-primary underline">See plans</Link></span>}
                </p>
              )}
              {token && (
                <div className="flex flex-wrap gap-4 px-1 text-sm">
                  <button onClick={() => setReportOpen(true)} className="flex items-center gap-1.5 font-semibold text-muted hover:text-ink"><Flag size={15} /> Report</button>
                  <button onClick={() => { if (window.confirm('Block this member? You will not see each other any more.')) block.mutate(undefined, { onSuccess: () => navigate('/search') }); }} className="flex items-center gap-1.5 font-semibold text-muted hover:text-red-600"><Ban size={15} /> Block</button>
                </div>
              )}
            </>
          )}
          <p className="flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800"><ShieldAlert size={18} className="mt-0.5 shrink-0" /><span>Never send money to anyone you meet here. Meet in public places with family. <Link to="/safety" className="font-semibold underline">Safety tips</Link></span></p>
        </aside>
      </div>

      <Modal open={interestOpen} onClose={() => setInterestOpen(false)} title="Send interest"
        footer={<Button loading={interest.isPending} onClick={() => interest.mutate(undefined, { onSuccess: () => { setInterestOpen(false); setNote(''); } })}>Send</Button>}>
        <Textarea label="Short message (optional)" maxLength={300} value={note} onChange={(e) => setNote(e.target.value)} placeholder="Assalamu alaikum, we liked your biodata…" hint={`${note.length}/300`} />
      </Modal>
      <Modal open={reportOpen} onClose={() => setReportOpen(false)} title="Report this profile"
        footer={<Button variant="danger" disabled={!report.reason_id} loading={sendReport.isPending} onClick={() => sendReport.mutate(undefined, { onSuccess: () => setReportOpen(false) })}>Submit report</Button>}>
        <div className="space-y-4">
          <Select label="Reason" required value={report.reason_id} onChange={(e) => setReport({ ...report, reason_id: e.target.value })} options={(lk?.report_reasons || []).map((r) => ({ value: r.id, label: r.name }))} />
          <Textarea label="Details (optional)" maxLength={1000} value={report.note} onChange={(e) => setReport({ ...report, note: e.target.value })} />
        </div>
      </Modal>
    </Container>
  );
}
