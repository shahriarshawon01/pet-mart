import { useQuery } from '@tanstack/react-query';
import { ArrowRight, Bookmark, Heart, Phone, Sparkles } from 'lucide-react';
import { Link } from 'react-router-dom';
import { api } from '@/lib/api';
import type { ProfileCard as Card } from '@/lib/types';
import { label } from '@/lib/format';
import { useAuth } from '@/context/AuthContext';
import { useTitle } from '@/hooks/useTitle';
import { PageTitle } from '@/components/ui/Container';
import { Button } from '@/components/ui/Button';
import { Badge, Card as Box, Skeleton, statusTone } from '@/components/ui/Card';
import { ProfileCard } from '@/components/profile/ProfileCard';

export default function Dashboard() {
  useTitle('Dashboard');
  const { me, loading } = useAuth();
  const p = me?.profile;
  const matches = useQuery({
    queryKey: ['profiles', 'suggested', p?.preference],
    queryFn: () => api.get<Card[]>('/profiles', {
      per_page: 8, sort: 'active',
      ...(p?.preference.age_min ? { age_min: p.preference.age_min } : {}), ...(p?.preference.age_max ? { age_max: p.preference.age_max } : {}),
      ...(p?.preference.religion_ids.length ? { religion_ids: p.preference.religion_ids } : {}),
    }).then((r) => r.data),
    enabled: p?.status === 'active' || p?.status === 'hidden',
  });

  if (loading || !me) return <div className="space-y-4"><Skeleton className="h-10 w-1/2" /><Skeleton className="h-36" /><Skeleton className="h-64" /></div>;

  const quota = (k: string) => { const e = me.entitlements[k]; return !e ? '0' : e.type === 'boolean' ? 'Yes' : e.remaining === null ? 'Unlimited' : `${e.remaining}`; };

  return (
    <div className="space-y-6">
      <PageTitle title={`Hello, ${me.user.name.split(' ')[0]}`} text="Here is what is happening with your biodata." />

      {!p ? (
        <Box className="flex flex-wrap items-center justify-between gap-4 border-primary/30 bg-primary-soft p-5">
          <div><h2 className="font-bold">Create your biodata to get started</h2><p className="text-sm text-muted">It takes about 10 minutes. You can save and continue later.</p></div>
          <Button to="/account/profile" icon={<ArrowRight size={18} />}>Create biodata</Button>
        </Box>
      ) : (
        <Box className="p-5">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div className="flex items-center gap-3"><Badge tone={statusTone(p.status)}>{label(p.status)}</Badge><span className="text-sm text-muted">ID {p.code} · {p.completeness_percent}% complete</span></div>
            <Button size="sm" variant="outline" to="/account/profile">Edit biodata</Button>
          </div>
          {(p.status === 'draft' || p.status === 'rejected') && <p className="mt-3 text-sm text-ink">Finish your biodata and submit it for review so others can find you.</p>}
          {p.status === 'pending' && <p className="mt-3 text-sm text-muted">Your biodata is under review. We will let you know by SMS.</p>}
        </Box>
      )}

      <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
        {[
          { to: '/account/interests', icon: Heart, t: 'Interests left', v: quota('send_interest') },
          { to: '/account/contact-requests', icon: Phone, t: 'Contact requests left', v: quota('contact_request') },
          { to: '/account/shortlist', icon: Bookmark, t: 'Shortlist', v: 'View' },
          { to: '/account/plan', icon: Sparkles, t: 'Chat', v: quota('chat') },
        ].map(({ to, icon: Icon, t, v }) => (
          <Link key={t} to={to} className="rounded-[var(--radius-md)] border border-border bg-white p-4 hover:shadow-[var(--shadow-md)]">
            <Icon size={20} className="text-primary" /><p className="mt-3 text-2xl font-extrabold">{v}</p><p className="text-sm text-muted">{t}</p>
          </Link>
        ))}
      </div>

      {(p?.status === 'active' || p?.status === 'hidden') && (
        <section>
          <div className="mb-4 flex items-center justify-between"><h2 className="text-lg font-bold">Suggested for you</h2><Button size="sm" variant="ghost" to="/search">See all</Button></div>
          {matches.isLoading ? <Skeleton className="h-64" /> : matches.data?.length ? (
            <div className="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4">{matches.data.map((c) => <ProfileCard key={c.code} p={c} />)}</div>
          ) : <p className="text-sm text-muted">No suggestions yet. Try the search page with wider filters.</p>}
        </section>
      )}
    </div>
  );
}
