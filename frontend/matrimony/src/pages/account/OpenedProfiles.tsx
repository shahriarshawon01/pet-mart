import { useQuery } from '@tanstack/react-query';
import { Eye, Lock } from 'lucide-react';
import { api } from '@/lib/api';
import type { ProfileCard as Card } from '@/lib/types';
import { useTitle } from '@/hooks/useTitle';
import { PageTitle } from '@/components/ui/Container';
import { Button } from '@/components/ui/Button';
import { EmptyState, ErrorState } from '@/components/ui/Card';
import { ProfileCard, CardGridSkeleton } from '@/components/profile/ProfileCard';

/**
 * Profiles the member has spent a view on. They open again for free while the member has a plan with profile views;
 * after the plan ends they stay listed, locked, until the member takes a plan again.
 */
export default function OpenedProfiles() {
  useTitle('Opened profiles');
  const q = useQuery({
    queryKey: ['opened-profiles'],
    queryFn: () => api.get<Card[]>('/opened-profiles').then((r) => ({ profiles: r.data, active: r.meta?.access_active === true })),
  });
  return (
    <div>
      <PageTitle title="Opened profiles" text="Profiles you have used a profile view on. Opening them again does not use another view." />
      {q.data && !q.data.active && !!q.data.profiles.length && (
        <div className="mb-4 flex items-start gap-3 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm">
          <Lock size={18} className="mt-0.5 shrink-0 text-amber-700" />
          <p className="flex-1"><strong>Your plan has ended.</strong> These profiles are locked until you take a plan again. They will then open without using new views.</p>
          <Button size="sm" to="/plans">See plans</Button>
        </div>
      )}
      {q.isError ? <ErrorState onRetry={() => q.refetch()} /> : q.isLoading ? <CardGridSkeleton n={4} /> : !q.data?.profiles.length ? (
        <EmptyState icon={<Eye size={24} />} title="No opened profiles yet" text="Profiles you open with your plan appear here." action={<Button to="/search" variant="outline">Search profiles</Button>} />
      ) : (
        <div className="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4">
          {q.data.profiles.map((p) => <ProfileCard key={p.code} p={p} />)}
        </div>
      )}
    </div>
  );
}
