import { Link } from 'react-router-dom';
import { HeartHandshake } from 'lucide-react';
import { SITE_NAME } from '@/lib/format';
import { useSettings } from '@/hooks/useSettings';

export function Brand({ light = false }: { light?: boolean }) {
  const name = useSettings().site_name || SITE_NAME;
  return (
    <Link to="/" className="flex shrink-0 items-center gap-2 rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary" aria-label={`${name} – home`}>
      <span className="grid h-10 w-10 place-items-center rounded-xl bg-primary text-white shadow-sm"><HeartHandshake size={22} aria-hidden="true" /></span>
      <span className={`text-xl font-extrabold tracking-tight sm:text-[1.35rem] ${light ? 'text-white' : 'text-ink'}`}>{name}</span>
    </Link>
  );
}
