import { useMemo, useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { BookmarkPlus, SlidersHorizontal, SearchX } from 'lucide-react';
import { toast } from 'sonner';
import { api, errorMessage, type Envelope } from '@/lib/api';
import type { ProfileCard as Card } from '@/lib/types';
import { useAuth } from '@/context/AuthContext';
import { useLookups } from '@/hooks/useLookups';
import { useTitle } from '@/hooks/useTitle';
import { Container, PageTitle } from '@/components/ui/Container';
import { Button } from '@/components/ui/Button';
import { EmptyState, ErrorState } from '@/components/ui/Card';
import { Input, Select } from '@/components/ui/Field';
import { Modal } from '@/components/ui/Modal';
import { Pagination } from '@/components/ui/Pagination';
import { ProfileCard, CardGridSkeleton } from '@/components/profile/ProfileCard';
import { FilterPanel, filtersFromQuery, filtersToApi, filtersToQuery, type Filters } from '@/components/profile/FilterPanel';

const SORTS = [{ value: 'newest', label: 'Newest' }, { value: 'active', label: 'Recently active' }, { value: 'age_asc', label: 'Age: young first' }, { value: 'age_desc', label: 'Age: older first' }];

export default function Search() {
  useTitle('Search');
  const { token, me } = useAuth();
  const { data: lk } = useLookups();
  const [params, setParams] = useSearchParams();
  const applied = useMemo(() => filtersFromQuery(params), [params]);
  const page = Number(params.get('page') || 1);
  const [draft, setDraft] = useState<Filters>(applied);
  const [drawer, setDrawer] = useState(false);
  const [saveOpen, setSaveOpen] = useState(false);
  const [saveName, setSaveName] = useState('');
  const apiFilters = filtersToApi(applied, lk?.locations.districts);

  const q = useQuery({
    queryKey: ['profiles', apiFilters, page, !!token],
    queryFn: () => api.get<Card[]>('/profiles', { ...apiFilters, page, per_page: 20 }) as Promise<Envelope<Card[]>>,
    placeholderData: keepPreviousData,
  });

  const apply = (f: Filters, p = 1) => {
    setParams({ ...filtersToQuery(f), ...(p > 1 ? { page: String(p) } : {}) });
    setDrawer(false);
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };
  const reset = () => { setDraft({}); apply({}); };

  const saveSearch = async () => {
    try {
      await api.post('/saved-searches', { name: saveName, filters: apiFilters });
      toast.success('Search saved.');
      setSaveOpen(false);
    } catch (err) { toast.error(errorMessage(err)); }
  };

  const showGender = !me?.profile; // members always see the opposite gender
  const meta = q.data?.meta;

  return (
    <Container className="py-6 sm:py-8">
      <PageTitle title="Search profiles" text={meta?.total !== undefined ? `${meta.total} profile${meta.total === 1 ? '' : 's'} found` : undefined}
        action={
          <div className="flex items-center gap-2">
            <Select aria-label="Sort" value={applied.sort || 'newest'} onChange={(e) => apply({ ...applied, sort: e.target.value })} options={SORTS} placeholder={false} />
            <Button variant="outline" className="lg:hidden" icon={<SlidersHorizontal size={18} />} onClick={() => { setDraft(applied); setDrawer(true); }}>Filters</Button>
            {me?.profile && <Button variant="outline" icon={<BookmarkPlus size={18} />} onClick={() => setSaveOpen(true)} className="hidden sm:inline-flex">Save</Button>}
          </div>
        } />
      {meta?.guest ? <p className="mb-5 rounded-lg bg-primary-soft px-4 py-3 text-sm text-primary">You are browsing as a guest: names show as initials. <a href="/login" className="font-semibold underline">Log in</a> to see more.</p> : null}

      <div className="grid gap-6 lg:grid-cols-[280px_1fr]">
        <aside className="hidden lg:block">
          <div className="sticky top-20 max-h-[calc(100vh-6rem)] overflow-y-auto rounded-[var(--radius-md)] border border-border bg-white p-5">
            <FilterPanel value={draft} onChange={setDraft} showGender={showGender} />
            <div className="mt-6 flex gap-2"><Button block onClick={() => apply(draft)}>Apply</Button><Button variant="ghost" onClick={reset}>Reset</Button></div>
          </div>
        </aside>
        <div className="min-w-0">
          {q.isError ? <ErrorState text={errorMessage(q.error)} onRetry={() => q.refetch()} />
            : q.isLoading ? <CardGridSkeleton />
            : q.data?.data.length === 0 ? <EmptyState icon={<SearchX size={26} />} title="No profiles match" text="Try widening the age range or removing some filters." action={<Button variant="outline" onClick={reset}>Clear filters</Button>} />
            : (
              <div className={`grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 xl:grid-cols-4 ${q.isFetching ? 'opacity-60' : ''}`}>
                {q.data?.data.map((p) => <ProfileCard key={p.code} p={p} />)}
              </div>
            )}
          {meta && <Pagination page={meta.current_page} last={meta.last_page} onChange={(p) => apply(applied, p)} />}
        </div>
      </div>

      <Modal open={drawer} onClose={() => setDrawer(false)} title="Filters" footer={<><Button variant="ghost" onClick={reset}>Reset</Button><Button onClick={() => apply(draft)}>Show results</Button></>}>
        <FilterPanel value={draft} onChange={setDraft} showGender={showGender} />
      </Modal>
      <Modal open={saveOpen} onClose={() => setSaveOpen(false)} title="Save this search" footer={<Button onClick={saveSearch} disabled={!saveName.trim()}>Save</Button>}>
        <Input label="Name" maxLength={60} value={saveName} onChange={(e) => setSaveName(e.target.value)} placeholder="e.g. Dhaka, 24–30" />
      </Modal>
    </Container>
  );
}
