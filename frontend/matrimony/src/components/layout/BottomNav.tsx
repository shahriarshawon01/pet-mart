import { NavLink } from 'react-router-dom';
import { Heart, Home, MessageCircle, Search, User } from 'lucide-react';
import { useAuth } from '@/context/AuthContext';

const ITEMS = [
  { to: '/dashboard', label: 'Home', icon: Home },
  { to: '/search', label: 'Search', icon: Search },
  { to: '/account/interests', label: 'Interests', icon: Heart },
  { to: '/account/messages', label: 'Chat', icon: MessageCircle },
  { to: '/account/profile', label: 'Me', icon: User },
];

/** Member bottom navigation on phones and tablets. */
export function BottomNav() {
  const { token } = useAuth();
  if (!token) return null;
  return (
    <nav className="fixed inset-x-0 bottom-0 z-40 print:hidden border-t border-border bg-white pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="Member">
      <ul className="grid grid-cols-5">
        {ITEMS.map(({ to, label, icon: Icon }) => (
          <li key={to}>
            <NavLink to={to} className={({ isActive }) => `flex min-h-14 flex-col items-center justify-center gap-0.5 text-[11px] font-semibold ${isActive ? 'text-primary' : 'text-zinc-500'}`}>
              <Icon size={21} aria-hidden="true" />{label}
            </NavLink>
          </li>
        ))}
      </ul>
    </nav>
  );
}
