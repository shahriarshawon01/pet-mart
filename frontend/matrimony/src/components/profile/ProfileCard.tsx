import type { MouseEvent, ReactNode } from 'react';
import { Link } from 'react-router-dom';
import { BadgeCheck, Briefcase, Lock, MapPin, UserRound } from 'lucide-react';
import type { ProfileCard as Card } from '@/lib/types';
import { height, label, place } from '@/lib/format';
import { useOpenProfile } from '@/hooks/useOpenProfile';

const LOCK_TEXT: Record<NonNullable<Card['photo_lock']>, string> = {
  login: 'Log in to see photo',
  private: 'Private photo',
  plan: 'Photo locked',
};

/** Pill shown over a blurred photo; the text says why it is locked. */
export function PhotoLockedPill({ reason }: { reason?: Card['photo_lock'] }) {
  return <span className="relative flex items-center gap-1.5 rounded-full bg-black/55 px-3 py-1 text-xs font-semibold text-white backdrop-blur-sm"><Lock size={13} aria-hidden="true" />{LOCK_TEXT[reason ?? 'plan']}</span>;
}

export function Avatar({ p, className = '' }: { p: Pick<Card, 'photo' | 'photo_locked' | 'photo_preview' | 'photo_lock' | 'gender'>; className?: string }) {
  if (p.photo) return <img src={p.photo} alt="" loading="lazy" className={`object-cover ${className}`} />;
  const tint = p.gender === 'female' ? 'from-rose-100 to-rose-200 text-rose-400' : 'from-zinc-100 to-zinc-200 text-zinc-400';
  if (p.photo_locked) {
    return (
      <div className={`relative grid place-items-center overflow-hidden bg-gradient-to-br ${tint} ${className}`}>
        {/* The server sends only a 16 px copy; blurring it keeps the face unrecognisable. */}
        {p.photo_preview && <img src={p.photo_preview} alt="" aria-hidden="true" className="absolute inset-0 h-full w-full scale-125 object-cover blur-xl" />}
        <PhotoLockedPill reason={p.photo_lock} />
      </div>
    );
  }
  return <div className={`grid place-items-center bg-gradient-to-br ${tint} ${className}`}><UserRound size={42} /></div>;
}

export function ProfileCard({ p, footer }: { p: Card; footer?: ReactNode }) {
  const { open, opening } = useOpenProfile();
  // Opening checks the member's plan first; without one (or with no views left) it goes to the plans page.
  const onOpen = (e: MouseEvent) => {
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return; // new tab: the profile page applies the same check
    e.preventDefault();
    open(p.code);
  };
  return (
    <article className="group flex flex-col overflow-hidden rounded-[var(--radius-md)] border border-border bg-white shadow-[var(--shadow-sm)] transition-shadow hover:shadow-[var(--shadow-md)]">
      <Link to={`/profile/${p.code}`} onClick={onOpen} aria-busy={opening === p.code} className={`relative block aspect-[4/5] overflow-hidden ${opening === p.code ? 'cursor-wait opacity-80' : ''}`}>
        <Avatar p={p} className="h-full w-full transition-transform duration-300 group-hover:scale-[1.03]" />
        <span className="absolute left-2 top-2 rounded-full bg-black/60 px-2 py-0.5 text-[11px] font-semibold text-white">{p.code}</span>
        {p.is_verified && <span className="absolute right-2 top-2 flex items-center gap-1 rounded-full bg-white/95 px-2 py-0.5 text-[11px] font-bold text-emerald-700"><BadgeCheck size={13} /> Verified</span>}
      </Link>
      <div className="flex flex-1 flex-col gap-1 p-3 sm:p-4">
        <Link to={`/profile/${p.code}`} onClick={onOpen} className="truncate font-bold text-ink hover:text-primary">{p.name}</Link>
        <p className="text-sm text-ink/80">{p.age} yrs · {height(p.height_cm)} · {label(p.marital_status)}</p>
        {p.religion && <p className="text-sm text-muted">{p.religion.name}</p>}
        {p.occupation && <p className="flex items-center gap-1.5 truncate text-sm text-muted"><Briefcase size={14} className="shrink-0" />{p.occupation.name}</p>}
        {place(p.location) && <p className="flex items-center gap-1.5 truncate text-sm text-muted"><MapPin size={14} className="shrink-0" />{place(p.location)}</p>}
        {footer && <div className="mt-auto pt-3">{footer}</div>}
      </div>
    </article>
  );
}

export function CardGridSkeleton({ n = 8 }: { n?: number }) {
  return (
    <div className="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 xl:grid-cols-4">
      {Array.from({ length: n }, (_, i) => (
        <div key={i} className="overflow-hidden rounded-[var(--radius-md)] border border-border bg-white">
          <div className="aspect-[4/5] animate-pulse bg-zinc-200/70" />
          <div className="space-y-2 p-4"><div className="h-4 w-2/3 animate-pulse rounded bg-zinc-200/70" /><div className="h-3 w-1/2 animate-pulse rounded bg-zinc-200/70" /></div>
        </div>
      ))}
    </div>
  );
}
