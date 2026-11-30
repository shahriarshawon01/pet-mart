import { useState, type ReactNode } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { BadgeCheck, Ban, Bookmark, BookmarkCheck, Flag, Heart, Lock, MessageCircle, Phone, ShieldAlert } from 'lucide-react';
import { api, errorMessage } from '@/lib/api';
import type { ProfileCard as Card, ProfileDetail as Detail } from '@/lib/types';
import { ago, height, label, place } from '@/lib/format';
import { useAuth } from '@/context/AuthContext';
import { useLookups } from '@/hooks/useLookups';
import { useTitle } from '@/hooks/useTitle';
import { actions, useProfileAction } from '@/hooks/useProfileActions';
import { Container } from '@/components/ui/Container';
import { Button } from '@/components/ui/Button';
import { Badge, Card as Box, ErrorState, Section, Skeleton } from '@/components/ui/Card';
import { Select, Textarea } from '@/components/ui/Field';
import { Modal } from '@/components/ui/Modal';
import { Avatar } from '@/components/profile/ProfileCard';

function Rows({ rows }: { rows: [string, ReactNode][] }) {
  const shown = rows.filter(([, v]) => v !== null && v !== undefined && v !== '' && v !== '—');
  if (!shown.length) return <p className="text-sm text-muted">Not provided.</p>;
  return (
    <dl className="grid gap-x-6 gap-y-3 sm:grid-cols-2">
      {shown.map(([k, v]) => <div key={k} className="flex flex-col border-b border-dashed border-border pb-2 sm:flex-row sm:gap-3"><dt className="shrink-0 text-sm text-muted sm:w-40">{k}</dt><dd className="text-sm font-medium text-ink">{v}</dd></div>)}
    </dl>
  );
}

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

  const q = useQuery({ queryKey: ['profile', code, !!token], queryFn: () => api.get<Detail>(`/profiles/${code}`).then((r) => r.data), retry: false });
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

  return (
    <Container className="py-6 sm:py-8">
      <div className="grid gap-6 lg:grid-cols-[360px_1fr]">
        <div className="space-y-4 lg:sticky lg:top-20 lg:self-start">
          <Box className="overflow-hidden">
            {photos.length ? <img src={photos[photo]} alt={`Photo of ${p.name}`} className="aspect-[4/5] w-full object-cover" /> : <Avatar p={p} className="aspect-[4/5] w-full" />}
            {photos.length > 1 && <div className="flex gap-2 overflow-x-auto p-3">{photos.map((src, i) => <button key={src} onClick={() => setPhoto(i)} aria-label={`Photo ${i + 1}`} className={`h-16 w-14 shrink-0 overflow-hidden rounded-md ring-2 ${i === photo ? 'ring-primary' : 'ring-transparent'}`}><img src={src} alt="" className="h-full w-full object-cover" /></button>)}</div>}
          </Box>
          {p.photo_locked && <p className="flex items-start gap-2 rounded-lg bg-zinc-100 p-3 text-sm text-muted"><Lock size={16} className="mt-0.5 shrink-0" />This member shows photos only to {token ? 'people whose interest they accepted' : 'logged-in members'}.</p>}
        </div>

        <div className="min-w-0 space-y-5">
          <Box className="p-5 sm:p-6">
            <div className="flex flex-wrap items-start justify-between gap-3">
              <div>
                <div className="flex flex-wrap items-center gap-2"><h1 className="text-2xl font-extrabold sm:text-3xl">{p.name}</h1>{p.is_verified && <Badge tone="success"><BadgeCheck size={14} /> NID verified</Badge>}</div>
                <p className="mt-1 text-sm text-muted">ID {p.code}{p.last_active_at && ` · Active ${ago(p.last_active_at)}`}</p>
              </div>
            </div>
            <div className="mt-4 flex flex-wrap gap-2 text-sm">
              {[`${p.age} years`, height(p.height_cm), label(p.marital_status), p.religion?.name, p.occupation?.name, place(p.location)].filter(Boolean).map((t) => <span key={t} className="rounded-full bg-zinc-100 px-3 py-1 font-medium">{t}</span>)}
            </div>

            {!isOwn && (
              <div className="mt-5 flex flex-wrap gap-2">
                <Button icon={<Heart size={18} />} onClick={() => (token ? setInterestOpen(true) : needLogin())}>Send interest</Button>
                {p.connected && <Button variant="secondary" icon={<MessageCircle size={18} />} to={`/account/messages?to=${p.code}`}>Message</Button>}
                <Button variant="outline" icon={saved ? <BookmarkCheck size={18} className="text-primary" /> : <Bookmark size={18} />} loading={toggleSave.isPending} onClick={() => (token ? toggleSave.mutate() : needLogin())}>{saved ? 'Shortlisted' : 'Shortlist'}</Button>
              </div>
            )}
            {isOwn && <p className="mt-5 rounded-lg bg-primary-soft p-3 text-sm text-primary">This is how other members see your profile. <Link to="/account/profile" className="font-semibold underline">Edit biodata</Link></p>}
          </Box>

          {!isOwn && (
            <Box className="p-5 sm:p-6">
              <h2 className="mb-3 flex items-center gap-2 text-lg font-bold"><Phone size={18} className="text-primary" /> Contact details</h2>
              {!token ? <div className="flex flex-wrap items-center justify-between gap-3"><p className="text-sm text-muted">Log in to request this member's contact details.</p><Button size="sm" onClick={needLogin}>Log in</Button></div>
                : contactStatus === 'approved' && p.contact?.details ? (
                  <Rows rows={[[p.contact.details.is_guardian ? 'Guardian' : 'Name', `${p.contact.details.name ?? ''}${p.contact.details.relation ? ` (${p.contact.details.relation})` : ''}`], ['Phone', p.contact.details.phone && <a href={`tel:${p.contact.details.phone}`} className="text-primary underline">{p.contact.details.phone}</a>], ['Email', p.contact.details.email]]} />
                ) : contactStatus === 'pending' ? <p className="text-sm text-muted">Your request is waiting for the member's approval.</p>
                : contactStatus === 'declined' ? <p className="text-sm text-muted">The member declined to share contact details.</p>
                : (
                  <div className="flex flex-wrap items-center justify-between gap-3">
                    <p className="flex items-center gap-2 text-sm text-muted"><Lock size={16} /> Shared only after the member approves your request. Uses 1 contact credit.</p>
                    <Button size="sm" variant="outline-primary" loading={contact.isPending} onClick={() => contact.mutate()}>Request contact</Button>
                  </div>
                )}
            </Box>
          )}

          {p.guest ? (
            <Box className="p-6 text-center"><Lock className="mx-auto text-primary" /><p className="mt-2 font-semibold">Log in to see the full biodata</p><p className="text-sm text-muted">Education, family details, lifestyle and partner expectations.</p><Button className="mt-4" onClick={needLogin}>Log in / Join free</Button></Box>
          ) : (
            <>
              {p.about && <Section title="About"><p className="whitespace-pre-line text-sm leading-relaxed text-ink/90">{p.about}</p></Section>}
              <Section title="Personal details">
                <Rows rows={[['Profile created by', label(p.created_for)], ['Age', `${p.age} years`], ['Height', p.height_cm ? `${height(p.height_cm)} (${p.height_cm} cm)` : null], ['Weight', p.weight_kg ? `${p.weight_kg} kg` : null], ['Blood group', p.blood_group], ['Marital status', label(p.marital_status)], ['Children', p.children_count ?? null], ['Religion', p.religion?.name], ['Caste / sect', p.caste?.name], ['Present address', place(p.location)], ['Permanent address', place(p.permanent_location)]]} />
              </Section>
              <Section title="Education and career">
                {p.educations?.length ? <ul className="mb-4 space-y-2">{p.educations.map((e, i) => <li key={i} className="rounded-lg bg-zinc-50 p-3 text-sm"><strong>{e.level?.name}</strong>{e.subject && ` – ${e.subject}`}<div className="text-muted">{[e.institution, e.passing_year, e.result].filter(Boolean).join(' · ')}</div></li>)}</ul> : null}
                <Rows rows={[['Occupation', p.occupation?.name], ['Details', p.occupation_detail], ['Monthly income', p.income_range?.name]]} />
              </Section>
              <Section title="Family">
                <Rows rows={[['Family type', label(p.family_type)], ['Economic status', label(p.family_economic_status)]]} />
                {!!p.family?.length && <ul className="mt-4 grid gap-2 sm:grid-cols-2">{p.family.map((m, i) => <li key={i} className="rounded-lg bg-zinc-50 p-3 text-sm"><strong>{label(m.relation)}</strong>{m.is_alive === false && ' (late)'}<div className="text-muted">{[m.occupation?.name, m.occupation_detail, m.marital_status && label(m.marital_status), m.note].filter(Boolean).join(' · ') || '—'}</div></li>)}</ul>}
              </Section>
              {!!p.answers?.length && (
                <Section title="Lifestyle and more">
                  <Rows rows={p.answers.map((a) => [a.question, Array.isArray(a.value) ? a.value.join(', ') : a.value])} />
                </Section>
              )}
            </>
          )}

          {token && !isOwn && (
            <div className="flex flex-wrap gap-4 text-sm">
              <button onClick={() => setReportOpen(true)} className="flex items-center gap-1.5 font-semibold text-muted hover:text-ink"><Flag size={15} /> Report profile</button>
              <button onClick={() => { if (window.confirm('Block this member? You will not see each other any more.')) block.mutate(undefined, { onSuccess: () => navigate('/search') }); }} className="flex items-center gap-1.5 font-semibold text-muted hover:text-red-600"><Ban size={15} /> Block</button>
            </div>
          )}
          <p className="flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800"><ShieldAlert size={18} className="mt-0.5 shrink-0" />Never send money to anyone you meet here. Meet in public places with family. <Link to="/safety" className="font-semibold underline">Safety tips</Link></p>
        </div>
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
