import type { ReactNode } from 'react';
import type { ProfileDetail } from '@/lib/types';
import { COMPANY_DOMAIN, date, height, label, place } from '@/lib/format';
import { COMPANY_LOGO } from '@/components/layout/Brand';
import { Avatar } from './ProfileCard';
import type { Row } from './BiodataSheet';

/*
 * Printable marriage biodata in the traditional style: white paper, ornamental frame, ribbon headings,
 * "Label : Value" rows and a framed photo. All ornaments are drawn here as SVG (no third-party artwork),
 * so they stay sharp in the PDF. The company logo and domain sit top right, so a printed copy shows where it came from.
 */

/** Top-right brand mark: logo, domain and "downloaded from". */
function BrandMark() {
  return (
    <div className="absolute right-6 top-6 z-10 flex flex-col items-center rounded-xl bg-white px-3 pb-2 pt-2 text-center sm:right-8 sm:top-8 print:right-7 print:top-7"
      style={{ border: `1.5px solid ${GOLD}`, boxShadow: `3px 3px 0 ${GOLD}33` }}>
      <img src={COMPANY_LOGO} alt={COMPANY_DOMAIN} className="h-16 w-16 object-contain print:h-14 print:w-14" />
      <span className="mt-1 h-px w-full" style={{ background: `${GOLD}88` }} aria-hidden="true" />
      <p className="mt-1 text-[9px] uppercase tracking-[0.14em] text-zinc-500">Downloaded from</p>
      <p className="text-[13px] font-bold leading-tight tracking-wide" style={{ color: MAROON }}>www.{COMPANY_DOMAIN}</p>
    </div>
  );
}

const MAROON = '#8a2a12';
const RUST = '#b5482a';
const GOLD = '#c9962b';
const LEAF = '#7d8c3c';

/** Corner flourish: a flower with buds on a curling vine. Rotated for the other corners. */
function Corner({ className = '' }: { className?: string }) {
  const petals = Array.from({ length: 8 }, (_, i) => i * 45);
  return (
    <svg viewBox="0 0 140 140" className={className} aria-hidden="true">
      <path d="M10 10 C 40 22, 52 46, 50 78 C 48 104, 64 122, 96 128" fill="none" stroke={GOLD} strokeWidth="2" />
      <path d="M10 10 C 22 40, 46 52, 78 50 C 104 48, 122 64, 128 96" fill="none" stroke={GOLD} strokeWidth="2" />
      {[[50, 78, -40], [72, 116, -70], [78, 50, 50], [116, 72, 20]].map(([x, y, r], i) => (
        <ellipse key={i} cx={x} cy={y} rx="9" ry="4" fill={LEAF} transform={`rotate(${r} ${x} ${y})`} />
      ))}
      {[[96, 128], [128, 96]].map(([x, y], i) => (
        <g key={i}><circle cx={x} cy={y} r="5.5" fill={RUST} /><circle cx={x} cy={y} r="2" fill={GOLD} /></g>
      ))}
      <g transform="translate(30 30)">
        {petals.map((a) => <ellipse key={a} cx="0" cy="-13" rx="7" ry="13" fill={a % 90 ? RUST : MAROON} opacity={a % 90 ? 0.9 : 1} transform={`rotate(${a})`} />)}
        <circle r="8" fill={GOLD} />
        <circle r="3.5" fill={MAROON} />
      </g>
      {[[62, 20], [20, 62], [86, 30], [30, 86]].map(([x, y], i) => <circle key={i} cx={x} cy={y} r="2.5" fill={GOLD} />)}
    </svg>
  );
}

/** Half-mandala fan for the top and bottom centre. */
function Fan({ className = '' }: { className?: string }) {
  const rays = Array.from({ length: 9 }, (_, i) => -80 + i * 20);
  return (
    <svg viewBox="0 0 200 70" className={className} aria-hidden="true">
      <path d="M20 8 Q100 90 180 8" fill="none" stroke={GOLD} strokeWidth="1.5" strokeDasharray="2 4" />
      <path d="M45 8 Q100 64 155 8" fill="none" stroke={GOLD} strokeWidth="1.5" />
      <g transform="translate(100 8)">
        {rays.map((a) => <ellipse key={a} cx="0" cy="26" rx="6" ry="16" fill={a % 40 === 0 ? MAROON : RUST} transform={`rotate(${a})`} />)}
        <path d="M-22 0 A22 22 0 0 0 22 0 Z" fill={GOLD} />
        <path d="M-12 0 A12 12 0 0 0 12 0 Z" fill={MAROON} />
      </g>
      <circle cx="100" cy="64" r="3.5" fill={RUST} />
      {[30, 170].map((x) => <ellipse key={x} cx={x} cy="12" rx="12" ry="4" fill={LEAF} transform={`rotate(${x < 100 ? 25 : -25} ${x} 12)`} />)}
    </svg>
  );
}

function Ribbon({ children, first = false }: { children: ReactNode; first?: boolean }) {
  return (
    <h2 className={`relative mb-3 ${first ? 'mt-0' : 'mt-7'} inline-block break-after-avoid py-1.5 pl-5 pr-9 text-[15px] font-bold uppercase tracking-[0.12em] text-white print:mt-4 print:text-[13px]`}
      style={{ background: `linear-gradient(90deg, ${MAROON}, ${RUST})`, clipPath: 'polygon(0 0, 100% 0, calc(100% - 14px) 50%, 100% 100%, 0 100%)', boxShadow: `4px 4px 0 ${GOLD}55` }}>
      <span className="absolute inset-y-0 left-0 w-1.5" style={{ background: GOLD }} aria-hidden="true" />
      {children}
    </h2>
  );
}

function Rows({ rows }: { rows: Row[] }) {
  const shown = rows.filter(([, v]) => v !== null && v !== undefined && v !== '' && v !== '—');
  if (!shown.length) return null;
  return (
    <dl className="grid grid-cols-[minmax(120px,170px)_14px_1fr] gap-y-1.5 text-[15px] print:gap-y-1 print:text-[12.5px]">
      {shown.map(([k, v], i) => (
        <div key={`${k}-${i}`} className="contents">
          <dt className="font-semibold" style={{ color: MAROON }}>{k}</dt>
          <dd className="text-center" style={{ color: MAROON }}>{k ? ':' : ''}</dd>
          <dd className="min-w-0 break-words text-zinc-800">{v}</dd>
        </div>
      ))}
    </dl>
  );
}

export function BiodataTemplate({ p, photo, siteName, birthDate, extra = [] }: {
  p: ProfileDetail; photo?: string | null; siteName: string; birthDate?: string | null;
  extra?: { title: string; rows: Row[] }[];
}) {
  const educations = (p.educations || []).map((e, i) => [
    i === 0 ? 'Education' : '',
    [e.level?.name, e.subject && `(${e.subject})`].filter(Boolean).join(' ') + ([e.institution, e.passing_year].filter(Boolean).length ? ` — ${[e.institution, e.passing_year].filter(Boolean).join(', ')}` : ''),
  ] as Row);

  const sections: { title: string; rows: Row[] }[] = [
    {
      title: 'Personal details',
      rows: [
        ['Name', p.name], ['Gender', label(p.gender)], ['Date of birth', birthDate ? date(birthDate) : null], ['Age', `${p.age} years`],
        ['Height', p.height_cm ? `${height(p.height_cm)} (${p.height_cm} cm)` : null], ['Weight', p.weight_kg ? `${p.weight_kg} kg` : null],
        ['Blood group', p.blood_group], ['Marital status', label(p.marital_status)], ['Children', p.children_count ? p.children_count : null],
        ['Religion', p.religion?.name], ['Caste / sect', p.caste?.name],
        ['Present address', place(p.location)], ['Permanent address', place(p.permanent_location)], ['Biodata by', label(p.created_for)],
      ],
    },
    {
      title: 'Education and career',
      rows: [...educations, ['Occupation', p.occupation?.name], ['Job details', p.occupation_detail], ['Monthly income', p.income_range?.name]],
    },
    {
      title: 'Family details',
      rows: [
        ['Family type', label(p.family_type)], ['Economic status', label(p.family_economic_status)],
        ...(p.family || []).map((m) => [
          `${label(m.relation)}${m.is_alive === false ? ' (late)' : ''}`,
          [m.occupation?.name, m.occupation_detail, m.marital_status && label(m.marital_status), m.note].filter(Boolean).join(' · ') || null,
        ] as Row),
      ],
    },
    { title: 'Lifestyle', rows: (p.answers || []).map((a) => [a.question, Array.isArray(a.value) ? a.value.join(', ') : a.value] as Row) },
    ...extra,
  ];

  return (
    <article className="biodata-template relative mx-auto w-full max-w-[820px] overflow-hidden bg-white shadow-[var(--shadow-lg)] print:max-w-none print:shadow-none"
      style={{ border: `3px double ${RUST}`, outline: `1px solid ${GOLD}66`, outlineOffset: '-10px', minHeight: '1120px' }}>
      {/* inner dotted rule */}
      <div className="pointer-events-none absolute inset-[18px] rounded-sm" style={{ border: `1.5px dotted ${GOLD}` }} aria-hidden="true" />
      <Corner className="pointer-events-none absolute left-1 top-1 h-36 w-36 print:h-28 print:w-28" />
      <BrandMark />
      <Corner className="pointer-events-none absolute bottom-1 left-1 h-28 w-28 -scale-y-100 print:h-24 print:w-24" />
      <Corner className="pointer-events-none absolute bottom-1 right-1 h-28 w-28 -scale-100 print:h-24 print:w-24" />
      <Fan className="pointer-events-none absolute left-1/2 top-3 h-20 w-60 -translate-x-1/2" />

      <div className="relative px-8 pb-40 pt-36 sm:px-16 sm:pt-24 print:px-14 print:pb-32 print:pt-20">
        <div className="mb-6 text-center">
          <p className="font-serif text-3xl font-bold tracking-[0.3em]" style={{ color: MAROON }}>BIODATA</p>
          <div className="mx-auto mt-1 flex max-w-xs items-center gap-2" aria-hidden="true">
            <span className="h-px flex-1" style={{ background: GOLD }} /><span className="h-2 w-2 rotate-45" style={{ background: RUST }} /><span className="h-px flex-1" style={{ background: GOLD }} />
          </div>
        </div>

        <div className="grid gap-6 sm:grid-cols-[1fr_210px] print:grid-cols-[1fr_190px]">
          <div className="min-w-0 sm:order-none">
            <Ribbon first>{sections[0].title}</Ribbon>
            <Rows rows={sections[0].rows} />
          </div>
          <div className="order-first mx-auto w-48 sm:order-none sm:w-full">
            <div className="rounded-lg bg-white p-1.5" style={{ border: `2px solid ${RUST}`, boxShadow: `6px 6px 0 ${GOLD}40` }}>
              {photo ? <img src={photo} alt={`Photo of ${p.name}`} className="aspect-[4/5] w-full rounded object-cover" /> : <Avatar p={p} className="aspect-[4/5] w-full rounded" />}
            </div>
            <p className="mt-2 text-center text-xs font-semibold" style={{ color: MAROON }}>ID: {p.code}</p>
          </div>
        </div>

        {p.about && (
          <section className="break-inside-avoid">
            <Ribbon>About me</Ribbon>
            <p className="whitespace-pre-line text-[15px] leading-relaxed text-zinc-800 print:text-[12.5px]">{p.about}</p>
          </section>
        )}
        {sections.slice(1).map((s) => {
          const shown = s.rows.filter(([, v]) => v !== null && v !== undefined && v !== '' && v !== '—');
          return shown.length ? <section key={s.title} className="break-inside-avoid"><Ribbon>{s.title}</Ribbon><Rows rows={shown} /></section> : null;
        })}
      </div>

      <div className="absolute inset-x-0 bottom-3 flex flex-col items-center" aria-hidden="false">
        <Fan className="h-16 w-52 rotate-180" />
        <p className="-mt-1 rounded-full bg-white px-3 text-[11px] font-semibold" style={{ color: MAROON }}>Downloaded from {COMPANY_DOMAIN} · {siteName} · {p.code} · {date(new Date().toISOString())}</p>
      </div>
    </article>
  );
}
