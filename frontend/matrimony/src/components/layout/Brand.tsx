import { Link } from 'react-router-dom';
import { SITE_NAME } from '@/lib/format';
import { useSettings } from '@/hooks/useSettings';

/** Company logo (Seba Dut) + site name. `light` = white text for dark backgrounds. */
export const COMPANY_LOGO = '/brand/seba-dut-logo.png';

export function Brand({ light = false }: { light?: boolean }) {
  const name = useSettings().site_name || SITE_NAME;
  return (
    <Link to="/" className="flex shrink-0 items-center gap-2.5 rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary" aria-label={`${name} – home`}>
      <img src={COMPANY_LOGO} alt="" width="40" height="40" className={`h-10 w-10 rounded-xl bg-white object-contain p-0.5 shadow-sm ring-1 ${light ? 'ring-white/20' : 'ring-black/5'}`} />
      <span className={`text-xl font-extrabold tracking-tight sm:text-[1.35rem] ${light ? 'text-white' : 'text-ink'}`}>{name}</span>
    </Link>
  );
}
