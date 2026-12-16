import { useQuery } from '@tanstack/react-query';
import { Bookmark } from 'lucide-react';
import { api } from '@/lib/api';
import type { ProfileCard as Card } from '@/lib/types';
import { useTitle } from '@/hooks/useTitle';
import { actions, useProfileAction } from '@/hooks/useProfileActions';
import { PageTitle } from '@/components/ui/Container';
import { Button } from '@/components/ui/Button';
import { EmptyState, ErrorState } from '@/components/ui/Card';
import { ProfileCard, CardGridSkeleton } from '@/components/profile/ProfileCard';

export default function Shortlist() {
  useTitle('Shortlist');
  const q = useQuery({ queryKey: ['shortlist'], queryFn: () => api.get<Card[]>('/shortlist').then((r) => r.data) });
  const remove = useProfileAction((code: string) => actions.shortlist(code, false), [['shortlist']]);
  return (
    <div>
      <PageTitle title="Shortlist" text="Profiles you saved to look at again." />
      {q.isError ? <ErrorState onRetry={() => q.refetch()} /> : q.isLoading ? <CardGridSkeleton n={4} /> : !q.data?.length ? (
        <EmptyState icon={<Bookmark size={24} />} title="Your shortlist is empty" text="Tap Shortlist on any profile to save it here." action={<Button to="/search" variant="outline">Search profiles</Button>} />
      ) : (
        <div className="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4">
          {q.data.map((p) => <ProfileCard key={p.code} p={p} footer={<Button size="sm" variant="ghost" block loading={remove.isPending && remove.variables === p.code} onClick={() => remove.mutate(p.code)}>Remove</Button>} />)}
        </div>
      )}
    </div>
  );
}
