import type { ReactNode } from 'react';
import { BadgeCheck, Briefcase, Calendar, GraduationCap, HeartHandshake, MapPin, Ruler, Sparkles, UserRound } from 'lucide-react';
import type { ProfileDetail } from '@/lib/types';
import { COMPANY_DOMAIN, date, height, label, place } from '@/lib/format';
import { COMPANY_LOGO } from '@/components/layout/Brand';
import { Avatar } from './ProfileCard';

export type Row = [string, ReactNode];

const present = (rows: Row[]) => rows.filter(([, v]) => v !== null && v !== undefined && v !== '' && v !== '—');

/** Numbered section heading with a rule, as on a printed biodata. */
function Heading({ n, title, icon, onlyYou }: { n: number; title: string; icon: ReactNode; onlyYou?: boolean }) {
  return (
    <div className="mb-3 flex items-center gap-3 break-after-avoid">
      <span className="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-primary-soft text-primary print:h-7 print:w-7">{icon}</span>
      <h2 className="text-base font-extrabold uppercase tracking-wide text-ink print:text-sm">
        <span className="mr-2 text-primary">{String(n).padStart(2, '0')}</span>{title}
      </h2>
      <span className="h-px flex-1 bg-border" aria-hidden="true" />
      {onlyYou && <span className="rounded-full bg-zinc-100 px-2 py-0.5 text-[11px] font-semibold text-muted print:hidden">Only in your PDF</span>}
    </div>
  );
}

/** Two-column label/value table. */
function Facts({ rows }: { rows: Row[] }) {
  const shown = present(rows);
  if (!shown.length) return <p className="text-sm text-muted">Not provided.</p>;
  return (
    <dl className="grid overflow-hidden rounded-xl ring-1 ring-border sm:grid-cols-2 print:grid-cols-2">
      {shown.map(([k, v]) => (
        <div key={k} className="flex gap-3 border-b border-border px-3 py-2.5 text-sm odd:bg-zinc-50/70 sm:[&:nth-last-child(-n+2)]:border-b-0 print:py-1.5">
          <dt className="w-36 shrink-0 text-muted print:w-32">{k}</dt>
          <dd className="min-w-0 font-semibold text-ink">{v}</dd>
        </div>
      ))}
    </dl>
  );
}

/** Simple table for repeating rows (education, family). */
function Table({ head, rows }: { head: string[]; rows: ReactNode[][] }) {
  return (
    <div className="overflow-x-auto rounded-xl ring-1 ring-border">
      <table className="w-full text-left text-sm">
        <thead className="bg-zinc-50 text-xs uppercase tracking-wide text-muted"><tr>{head.map((h) => <th key={h} className="px-3 py-2 font-semibold">{h}</th>)}</tr></thead>
        <tbody>{rows.map((r, i) => <tr key={i} className="border-t border-border">{r.map((c, j) => <td key={j} className={`px-3 py-2 align-top ${j === 0 ? 'font-semibold text-ink' : 'text-ink/85'}`}>{c || '—'}</td>)}</tr>)}</tbody>
      </table>
    </div>
  );
}

function Fact({ icon, k, v }: { icon: ReactNode; k: string; v: ReactNode }) {
  if (!v || v === '—') return null;
  return (
    <div className="flex items-center gap-2.5 rounded-xl bg-white/80 px-3 py-2 ring-1 ring-border">
      <span className="text-primary">{icon}</span>
      <div className="min-w-0"><p className="text-[11px] uppercase tracking-wide text-muted">{k}</p><p className="truncate text-sm font-bold text-ink">{v}</p></div>
    </div>
  );
}

/**
 * The biodata as one document: same layout on screen and in the PDF (print).
 * `extra` adds owner-only sections (partner expectations, contact) to the member's own copy.
 */
export function BiodataSheet({ p, siteName, photo, gallery, extra = [] }: {
  p: ProfileDetail; siteName: string; photo?: string | null; gallery?: ReactNode;
  extra?: { title: string; icon: ReactNode; rows: Row[] }[];
}) {
  let n = 0;
  const sections: { title: string; icon: ReactNode; body: ReactNode; show: boolean; onlyYou?: boolean }[] = [
    { title: 'About', icon: <UserRound size={16} />, show: !!p.about, body: <p className="whitespace-pre-line text-sm leading-relaxed text-ink/90">{p.about}</p> },
    {
      title: 'Personal details', icon: <UserRound size={16} />, show: true,
      body: <Facts rows={[['Biodata created by', label(p.created_for)], ['Age', `${p.age} years`], ['Height', p.height_cm ? `${height(p.height_cm)} (${p.height_cm} cm)` : null], ['Weight', p.weight_kg ? `${p.weight_kg} kg` : null], ['Blood group', p.blood_group], ['Marital status', label(p.marital_status)], ['Children', p.children_count ?? null], ['Religion', p.religion?.name], ['Caste / sect', p.caste?.name], ['Present address', place(p.location)], ['Permanent address', place(p.permanent_location)]]} />,
    },
    {
      title: 'Education', icon: <GraduationCap size={16} />, show: !!p.educations?.length,
      body: <Table head={['Degree', 'Subject', 'Institution', 'Year', 'Result']} rows={(p.educations || []).map((e) => [e.level?.name, e.subject, e.institution, e.passing_year, e.result])} />,
    },
    {
      title: 'Career', icon: <Briefcase size={16} />, show: true,
      body: <Facts rows={[['Occupation', p.occupation?.name], ['Details', p.occupation_detail], ['Monthly income', p.income_range?.name]]} />,
    },
    {
      title: 'Family', icon: <HeartHandshake size={16} />, show: true,
      body: (
        <div className="space-y-3">
          <Facts rows={[['Family type', label(p.family_type)], ['Economic status', label(p.family_economic_status)]]} />
          {!!p.family?.length && <Table head={['Relation', 'Occupation', 'Details']} rows={p.family.map((m) => [`${label(m.relation)}${m.is_alive === false ? ' (late)' : ''}`, [m.occupation?.name, m.occupation_detail].filter(Boolean).join(' · '), [m.marital_status && label(m.marital_status), m.note].filter(Boolean).join(' · ')])} />}
        </div>
      ),
    },
    {
      title: 'Lifestyle and more', icon: <Sparkles size={16} />, show: !!p.answers?.length,
      body: <Facts rows={(p.answers || []).map((a) => [a.question, Array.isArray(a.value) ? a.value.join(', ') : a.value])} />,
    },
    ...extra.map((x) => ({ title: x.title, icon: x.icon, show: present(x.rows).length > 0, body: <Facts rows={x.rows} />, onlyYou: true })),
  ];

  return (
    <article className="biodata-sheet overflow-hidden rounded-2xl bg-white shadow-[var(--shadow-md)] ring-1 ring-border print:rounded-none print:shadow-none print:ring-0">
      {/* Letterhead */}
      <div className="h-1.5 bg-gradient-to-r from-primary via-rose-400 to-amber-400" aria-hidden="true" />
      <header className="flex items-center justify-between gap-3 border-b border-border bg-white px-5 py-3 sm:px-8">
        <div>
          <p className="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted">{siteName} · Marriage biodata</p>
          <p className="mt-0.5 text-sm text-ink">Biodata ID <span className="font-mono font-bold">{p.code}</span></p>
        </div>
        <div className="flex items-center gap-3 rounded-xl bg-white py-1.5 pl-3 pr-1.5 ring-1 ring-border">
          <div className="text-right leading-tight">
            <p className="text-[10px] uppercase tracking-[0.14em] text-muted">Downloaded from</p>
            <p className="text-sm font-extrabold text-ink">www.{COMPANY_DOMAIN}</p>
          </div>
          <img src={COMPANY_LOGO} alt={COMPANY_DOMAIN} className="h-12 w-12 object-contain" />
        </div>
      </header>

      {/* Profile head */}
      <section className="grid gap-5 bg-white px-5 py-6 sm:grid-cols-[200px_1fr] sm:px-8 print:grid-cols-[150px_1fr] print:py-4">
        <div className="mx-auto w-full max-w-[220px] sm:max-w-none">
          <div className="overflow-hidden rounded-2xl bg-white p-1.5 shadow-[var(--shadow-sm)] ring-1 ring-border">
            {photo ? <img src={photo} alt={`Photo of ${p.name}`} className="aspect-[4/5] w-full rounded-xl object-cover" /> : <Avatar p={p} className="aspect-[4/5] w-full rounded-xl" />}
          </div>
          {gallery}
        </div>
        <div className="min-w-0 self-center">
          <div className="flex flex-wrap items-center gap-2">
            <h1 className="text-3xl font-extrabold tracking-tight text-ink sm:text-4xl print:text-2xl">{p.name}</h1>
            {p.is_verified && <span className="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-200"><BadgeCheck size={14} /> NID verified</span>}
          </div>
          <p className="mt-1 text-sm text-muted">{[label(p.gender), p.religion?.name, place(p.location)].filter((x) => x && x !== '—').join(' · ')}</p>
          <div className="mt-4 grid grid-cols-2 gap-2 lg:grid-cols-3 print:grid-cols-3">
            <Fact icon={<Calendar size={16} />} k="Age" v={`${p.age} years`} />
            <Fact icon={<Ruler size={16} />} k="Height" v={height(p.height_cm)} />
            <Fact icon={<HeartHandshake size={16} />} k="Marital status" v={label(p.marital_status)} />
            <Fact icon={<GraduationCap size={16} />} k="Education" v={p.educations?.[0]?.level?.name} />
            <Fact icon={<Briefcase size={16} />} k="Occupation" v={p.occupation?.name} />
            <Fact icon={<MapPin size={16} />} k="Lives in" v={place(p.location)} />
          </div>
        </div>
      </section>

      <div className="space-y-6 px-5 py-6 sm:px-8 print:space-y-4 print:py-4">
        {sections.filter((s) => s.show).map((s) => (
          <section key={s.title} className="break-inside-avoid-page">
            <Heading n={++n} title={s.title} icon={s.icon} onlyYou={s.onlyYou} />
            {s.body}
          </section>
        ))}
      </div>

      <footer className="flex flex-wrap items-center justify-between gap-2 border-t border-border bg-white px-5 py-3 text-[11px] text-muted sm:px-8">
        <span>Downloaded from {COMPANY_DOMAIN} · {siteName} · Biodata {p.code} · {date(new Date().toISOString())}</span>
        <span>Please verify every detail yourself before any decision.</span>
      </footer>
    </article>
  );
}
