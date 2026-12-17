import { useState, type FormEvent } from 'react';
import { useNavigate } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { BadgeCheck, EyeOff, FileCheck2, HeartHandshake, Lock, Search, ShieldCheck, UserPlus } from 'lucide-react';
import { api } from '@/lib/api';
import type { Plan, ProfileCard as Card } from '@/lib/types';
import { useLookups } from '@/hooks/useLookups';
import { useTitle } from '@/hooks/useTitle';
import { useAuth } from '@/context/AuthContext';
import { safeUrl, useSettings } from '@/hooks/useSettings';
import { Button } from '@/components/ui/Button';
import { Container } from '@/components/ui/Container';
import { ProfileCard, CardGridSkeleton } from '@/components/profile/ProfileCard';
import { PlanGrid } from './Plans';
import { SITE_NAME } from '@/lib/format';

/** Colours the part after the first comma, e.g. "Find a life partner, <the respectful way.>" */
function heroTitle(title: string) {
  const i = title.indexOf(',');
  if (i < 0) return title;
  return <>{title.slice(0, i + 1)} <span className="text-primary">{title.slice(i + 1).trim()}</span></>;
}

export default function Home() {
  useTitle();
  const navigate = useNavigate();
  const { token } = useAuth();
  const { data: lk } = useLookups();
  const st = useSettings();
  const banner = safeUrl(st.home_hero_banner);
  const [q, setQ] = useState({ gender: 'female', age_min: '22', age_max: '30', religion: '' });

  const latest = useQuery({ queryKey: ['profiles', 'home'], queryFn: () => api.get<Card[]>('/profiles', { per_page: 8 }).then((r) => r.data) });
  const plans = useQuery({ queryKey: ['plans'], queryFn: () => api.get<Plan[]>('/plans').then((r) => r.data) });

  const search = (e: FormEvent) => {
    e.preventDefault();
    const p = new URLSearchParams({ gender: q.gender, age_min: q.age_min, age_max: q.age_max });
    if (q.religion) p.set('religion_ids', q.religion);
    navigate(`/search?${p}`);
  };
  const sel = 'min-h-12 w-full rounded-lg border border-white/15 bg-white px-3 text-[15px] text-ink focus:outline-none focus:ring-2 focus:ring-primary';
  const ages = Array.from({ length: 43 }, (_, i) => 18 + i);

  return (
    <>
      <section className="hero-gradient relative -mt-16 overflow-hidden pt-16 text-white">
        {banner && <><img src={banner} alt="" className="absolute inset-0 h-full w-full object-cover" /><div className="absolute inset-0 bg-gradient-to-b from-black/80 via-black/55 to-black/85" /></>}
        <div className="hero-grid pointer-events-none absolute inset-0 opacity-[0.06]" />
        <Container className="relative pb-12 pt-6 sm:pb-16 sm:pt-10">
          <div className="hero-fade">
            <span className="inline-flex max-w-full items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold ring-1 ring-white/15"><ShieldCheck size={14} /> {st.home_hero_badge || 'Every profile reviewed by our team'}</span>
            <h1 className="mt-4 text-3xl font-extrabold leading-tight tracking-tight sm:text-4xl lg:whitespace-nowrap lg:text-5xl">{heroTitle(st.home_hero_title || 'Find a life partner, the respectful way.')}</h1>
            <p className="mt-3 max-w-2xl text-base text-white/75 sm:text-lg">{st.home_hero_subtitle || 'Detailed biodata, NID-verified members, and contact details that are shared only when the other family agrees.'}</p>
          </div>
          <form onSubmit={search} className="mt-6 grid gap-3 rounded-2xl bg-white/10 p-4 ring-1 ring-white/15 backdrop-blur sm:grid-cols-2 lg:max-w-4xl lg:grid-cols-[1fr_0.7fr_0.7fr_1fr_auto]">
            <label className="sr-only" htmlFor="h-gender">Looking for</label>
            <select id="h-gender" className={sel} value={q.gender} onChange={(e) => setQ({ ...q, gender: e.target.value })}><option value="female">Looking for a bride</option><option value="male">Looking for a groom</option></select>
            <label className="sr-only" htmlFor="h-min">Minimum age</label>
            <select id="h-min" className={sel} value={q.age_min} onChange={(e) => setQ({ ...q, age_min: e.target.value })}>{ages.map((a) => <option key={a} value={a}>From {a}</option>)}</select>
            <label className="sr-only" htmlFor="h-max">Maximum age</label>
            <select id="h-max" className={sel} value={q.age_max} onChange={(e) => setQ({ ...q, age_max: e.target.value })}>{ages.map((a) => <option key={a} value={a}>To {a}</option>)}</select>
            <label className="sr-only" htmlFor="h-rel">Religion</label>
            <select id="h-rel" className={sel} value={q.religion} onChange={(e) => setQ({ ...q, religion: e.target.value })}><option value="">Any religion</option>{lk?.religions.map((r) => <option key={r.id} value={r.id}>{r.name}</option>)}</select>
            <Button type="submit" size="lg" icon={<Search size={18} />} className="sm:col-span-2 lg:col-span-1">Search</Button>
          </form>
          {!token && <p className="mt-4 text-sm text-white/70">New here? <a href="/login" className="font-semibold text-white underline underline-offset-4">Create a free biodata</a> in a few minutes.</p>}
        </Container>
      </section>

      <Container className="py-14 sm:py-20">
        <h2 className="text-center text-2xl font-extrabold sm:text-3xl">How it works</h2>
        <div className="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
          {[
            { icon: UserPlus, t: 'Create your biodata', d: 'Sign in with your mobile number and fill in your biodata step by step.' },
            { icon: FileCheck2, t: 'We review it', d: 'Our team checks every profile and photo before it goes live.' },
            { icon: HeartHandshake, t: 'Send interest', d: 'Shortlist profiles you like and send an interest with a short note.' },
            { icon: Lock, t: 'Contact with consent', d: 'Phone numbers are shared only after the other side approves.' },
          ].map(({ icon: Icon, t, d }, i) => (
            <div key={t} className="rounded-[var(--radius-md)] border border-border bg-white p-6">
              <div className="mb-4 flex items-center gap-3"><span className="grid h-11 w-11 place-items-center rounded-xl bg-primary-soft text-primary"><Icon size={22} /></span><span className="text-sm font-bold text-muted">Step {i + 1}</span></div>
              <h3 className="font-bold">{t}</h3><p className="mt-1 text-sm text-muted">{d}</p>
            </div>
          ))}
        </div>
      </Container>

      <section className="bg-white py-14 sm:py-20">
        <Container>
          <div className="mb-8 flex items-end justify-between gap-3">
            <div><h2 className="text-2xl font-extrabold sm:text-3xl">Recently joined</h2><p className="mt-1 text-sm text-muted">{token ? 'New members who match what you are looking for.' : 'Log in to see full names and more details.'}</p></div>
            <Button to="/search" variant="outline">View all</Button>
          </div>
          {latest.isLoading ? <CardGridSkeleton /> : (
            <div className="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 xl:grid-cols-4">{latest.data?.map((p) => <ProfileCard key={p.code} p={p} />)}</div>
          )}
          {latest.data?.length === 0 && <p className="text-center text-muted">Profiles will appear here once members join.</p>}
        </Container>
      </section>

      <Container className="py-14 sm:py-20">
        <h2 className="text-center text-2xl font-extrabold sm:text-3xl">Your privacy, protected</h2>
        <div className="mt-10 grid gap-5 md:grid-cols-3">
          {[
            { icon: BadgeCheck, t: 'NID verification', d: 'Members can verify with NID and a selfie. Verified profiles carry a badge.' },
            { icon: EyeOff, t: 'Photo controls', d: 'Photos stay blurred until a member takes a paid plan. You can also limit them to people you accepted.' },
            { icon: ShieldCheck, t: 'Report and block', d: 'Block anyone at any time. Reports are reviewed by our team.' },
          ].map(({ icon: Icon, t, d }) => (
            <div key={t} className="flex gap-4 rounded-[var(--radius-md)] bg-ink p-6 text-white"><Icon className="shrink-0 text-primary" size={26} /><div><h3 className="font-bold">{t}</h3><p className="mt-1 text-sm text-white/70">{d}</p></div></div>
          ))}
        </div>
      </Container>

      {!!plans.data?.some((p) => p.kind !== 'pack') && (
        <section className="bg-white py-14 sm:py-20">
          <Container>
            <h2 className="text-center text-2xl font-extrabold sm:text-3xl">Membership plans</h2>
            <p className="mx-auto mt-2 max-w-xl text-center text-sm text-muted">Creating a biodata and browsing are free. Upgrade to send more interests, request contact details and chat.</p>
            <div className="mt-10"><PlanGrid plans={plans.data.filter((p) => p.kind !== 'pack')} /></div>
          </Container>
        </section>
      )}

      <Container className="py-14 text-center sm:py-20">
        <h2 className="text-2xl font-extrabold sm:text-3xl">Start your search on {st.site_name || SITE_NAME}</h2>
        <div className="mt-6 flex justify-center gap-3"><Button to={token ? '/dashboard' : '/login'} size="lg">{token ? 'Go to dashboard' : 'Join free'}</Button><Button to="/stories" variant="outline" size="lg">Success stories</Button></div>
      </Container>
    </>
  );
}
