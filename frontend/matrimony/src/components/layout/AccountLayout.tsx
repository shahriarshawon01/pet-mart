import { NavLink, Outlet } from 'react-router-dom';
import { Ban, Bookmark, CreditCard, Eye, Heart, LayoutDashboard, MessageCircle, Phone, Settings, ShieldCheck, User } from 'lucide-react';
import { Container } from '@/components/ui/Container';

const LINKS = [
  { to: '/dashboard', label: 'Dashboard', icon: LayoutDashboard },
  { to: '/account/profile', label: 'My biodata', icon: User },
  { to: '/account/interests', label: 'Interests', icon: Heart },
  { to: '/account/contact-requests', label: 'Contact requests', icon: Phone },
  { to: '/account/shortlist', label: 'Shortlist', icon: Bookmark },
  { to: '/account/opened', label: 'Opened profiles', icon: Eye },
  { to: '/account/messages', label: 'Messages', icon: MessageCircle },
  { to: '/account/plan', label: 'My plan', icon: CreditCard },
  { to: '/account/verification', label: 'NID verification', icon: ShieldCheck },
  { to: '/account/blocked', label: 'Blocked', icon: Ban },
  { to: '/account/settings', label: 'Settings', icon: Settings },
];

export function AccountLayout() {
  return (
    <Container className="py-6 sm:py-8">
      <div className="grid gap-6 lg:grid-cols-[240px_1fr]">
        <aside className="hidden lg:block">
          <nav className="sticky top-20 space-y-1" aria-label="Account">
            {LINKS.map(({ to, label, icon: Icon }) => (
              <NavLink key={to} to={to} className={({ isActive }) => `flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-semibold ${isActive ? 'bg-primary-soft text-primary' : 'text-ink/80 hover:bg-zinc-100'}`}>
                <Icon size={18} aria-hidden="true" /> {label}
              </NavLink>
            ))}
          </nav>
        </aside>
        {/* Phones: horizontal scroll of the same links */}
        <nav className="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 lg:hidden" aria-label="Account">
          {LINKS.slice(1).map(({ to, label }) => (
            <NavLink key={to} to={to} className={({ isActive }) => `shrink-0 rounded-full border px-3.5 py-2 text-sm font-semibold ${isActive ? 'border-primary bg-primary-soft text-primary' : 'border-border bg-white text-ink'}`}>{label}</NavLink>
          ))}
        </nav>
        <div className="min-w-0"><Outlet /></div>
      </div>
    </Container>
  );
}
