import { useQuery } from '@tanstack/react-query';
import { Ban } from 'lucide-react';
import { api } from '@/lib/api';
import { date } from '@/lib/format';
import { useTitle } from '@/hooks/useTitle';
import { actions, useProfileAction } from '@/hooks/useProfileActions';
import { PageTitle } from '@/components/ui/Container';
import { Button } from '@/components/ui/Button';
import { Card, EmptyState, Skeleton } from '@/components/ui/Card';

export default function Blocked() {
  useTitle('Blocked');
  const q = useQuery({ queryKey: ['blocks'], queryFn: () => api.get<{ code: string | null; blocked_at: string }[]>('/blocks').then((r) => r.data) });
  const unblock = useProfileAction((code: string) => actions.block(code, false), [['blocks'], ['profiles']]);
  return (
    <div>
      <PageTitle title="Blocked members" text="Blocked members cannot see you, and you cannot see them." />
      {q.isLoading ? <Skeleton className="h-24" /> : !q.data?.length ? <EmptyState icon={<Ban size={24} />} title="You have not blocked anyone" /> : (
        <Card className="divide-y divide-border">
          {q.data.map((b) => b.code && (
            <div key={b.code} className="flex items-center justify-between gap-3 px-4 py-3">
              <div><p className="font-semibold">{b.code}</p><p className="text-xs text-muted">Blocked on {date(b.blocked_at)}</p></div>
              <Button size="sm" variant="outline" loading={unblock.isPending && unblock.variables === b.code} onClick={() => unblock.mutate(b.code!)}>Unblock</Button>
            </div>
          ))}
        </Card>
      )}
    </div>
  );
}
