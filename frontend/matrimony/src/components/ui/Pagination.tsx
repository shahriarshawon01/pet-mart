import { ChevronLeft, ChevronRight } from 'lucide-react';

export function Pagination({ page, last, onChange }: { page: number; last: number; onChange: (p: number) => void }) {
  if (last <= 1) return null;
  const btn = 'grid h-11 min-w-11 place-items-center rounded-lg border border-border bg-white px-3 text-sm font-semibold disabled:opacity-40';
  return (
    <nav className="mt-8 flex items-center justify-center gap-2" aria-label="Pagination">
      <button className={btn} disabled={page <= 1} onClick={() => onChange(page - 1)} aria-label="Previous page"><ChevronLeft size={18} /></button>
      <span className="px-3 text-sm text-muted">Page <strong className="text-ink">{page}</strong> of {last}</span>
      <button className={btn} disabled={page >= last} onClick={() => onChange(page + 1)} aria-label="Next page"><ChevronRight size={18} /></button>
    </nav>
  );
}
