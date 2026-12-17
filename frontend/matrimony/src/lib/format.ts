import type { Lookup } from './types';

export const SITE_NAME = import.meta.env.VITE_SITE_NAME || 'Matrimonial';
/** The company's main domain, printed on every downloaded biodata so readers know where it came from. */
export const COMPANY_DOMAIN = import.meta.env.VITE_COMPANY_DOMAIN || 'sebadut.com';

const words = (s: string) => s.replace(/_/g, ' ').replace(/^\w/, (c) => c.toUpperCase());
export const label = (value?: string | null) => (value ? words(value) : '—');

/** 165 → 5′ 5″ (165 cm) */
export function height(cm?: number | null): string {
  if (!cm) return '—';
  const inches = Math.round(cm / 2.54);
  return `${Math.floor(inches / 12)}′ ${inches % 12}″`;
}

export const heightOptions = Array.from({ length: (213 - 137) / 1 + 1 }, (_, i) => 137 + i)
  .filter((cm) => cm % 2 === 1 || cm === 137)
  .map((cm) => ({ value: cm, label: `${height(cm)} (${cm} cm)` }));

export const place = (l?: { location?: Lookup; country?: Lookup } | null) =>
  l ? [l.location?.name, l.country?.name].filter(Boolean).join(', ') : '';

export function date(iso?: string | null, withTime = false): string {
  if (!iso) return '—';
  const d = new Date(iso);
  return d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', ...(withTime ? { hour: '2-digit', minute: '2-digit' } : {}) });
}

export function ago(iso?: string | null): string {
  if (!iso) return '';
  const s = (Date.now() - new Date(iso).getTime()) / 1000;
  if (s < 60) return 'just now';
  if (s < 3600) return `${Math.floor(s / 60)} min ago`;
  if (s < 86400) return `${Math.floor(s / 3600)} h ago`;
  if (s < 86400 * 30) return `${Math.floor(s / 86400)} d ago`;
  return date(iso);
}

export const money = (n: number, currency = 'BDT') => `${currency === 'BDT' ? '৳' : currency + ' '}${n.toLocaleString('en-IN')}`;

export const initials = (name: string) => name.split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w[0]?.toUpperCase()).join('');
