import { useEffect, useRef, useState } from 'react';
import { Link, NavLink, useLocation, useNavigate } from 'react-router-dom';
import { ChevronDown, LogOut, Menu, Settings, User, X } from 'lucide-react';
import { useAuth } from '@/context/AuthContext';
import { Brand } from './Brand';
import { Button } from '@/components/ui/Button';
import { initials } from '@/lib/format';

const PUBLIC_LINKS = [
  { to: '/search', label: 'Search' },
  { to: '/plans', label: 'Plans' },
  { to: '/stories', label: 'Success stories' },
  { to: '/safety', label: 'Safety' },
];

export function Navbar() {
  const { token, me, logout } = useAuth();
  const navigate = useNavigate();
  const { pathname } = useLocation();
  const [open, setOpen] = useState(false);
  const [menu, setMenu] = useState(false);
  const [scrolled, setScrolled] = useState(false);
  const menuRef = useRef<HTMLDivElement>(null);
  const transparent = pathname === '/' && !scrolled && !open;

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 24);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    return () => window.removeEventListener('scroll', onScroll);
  }, []);
  useEffect(() => { setOpen(false); setMenu(false); }, [pathname]);
  useEffect(() => {
    const close = (e: MouseEvent) => menuRef.current && !menuRef.current.contains(e.target as Node) && setMenu(false);
    document.addEventListener('mousedown', close);
    return () => document.removeEventListener('mousedown', close);
  }, []);

  const doLogout = async () => { await logout(); navigate('/'); };
  const linkCls = ({ isActive }: { isActive: boolean }) =>
    `rounded-full px-3.5 py-2 text-[15px] font-semibold transition-colors ${transparent ? (isActive ? 'bg-white/15 text-white' : 'text-white/80 hover:text-white') : isActive ? 'bg-primary-soft text-primary' : 'text-ink/80 hover:text-ink hover:bg-zinc-100'}`;
  const name = me?.profile?.basic.display_name || me?.user.name || '';

  return (
    <header className={`sticky top-0 z-40 transition-colors print:hidden ${transparent ? 'bg-transparent' : 'border-b border-border bg-white/95 backdrop-blur'}`}>
      <div className="mx-auto flex h-16 max-w-7xl items-center gap-4 px-4 sm:px-6 lg:px-8">
        <Brand light={transparent} />
        <nav className="ml-6 hidden items-center gap-1 lg:flex" aria-label="Main">
          {PUBLIC_LINKS.map((l) => <NavLink key={l.to} to={l.to} className={linkCls}>{l.label}</NavLink>)}
          {token && <NavLink to="/dashboard" className={linkCls}>My dashboard</NavLink>}
        </nav>
        <div className="ml-auto flex items-center gap-2">
          {token ? (
            <div className="relative" ref={menuRef}>
              <button onClick={() => setMenu((m) => !m)} aria-expanded={menu} aria-haspopup="menu"
                className={`flex min-h-11 items-center gap-2 rounded-full py-1 pl-1 pr-3 ${transparent ? 'text-white hover:bg-white/10' : 'hover:bg-zinc-100'}`}>
                <span className="grid h-9 w-9 place-items-center rounded-full bg-primary text-sm font-bold text-white">{initials(name) || <User size={18} />}</span>
                <span className="hidden max-w-32 truncate text-sm font-semibold sm:block">{name}</span>
                <ChevronDown size={16} />
              </button>
              {menu && (
                <div role="menu" className="absolute right-0 mt-2 w-56 overflow-hidden rounded-xl border border-border bg-white py-1 shadow-[var(--shadow-lg)]">
                  <Link role="menuitem" to="/account/profile" className="flex items-center gap-2.5 px-4 py-2.5 text-sm hover:bg-zinc-50"><User size={16} /> My biodata</Link>
                  <Link role="menuitem" to="/account/settings" className="flex items-center gap-2.5 px-4 py-2.5 text-sm hover:bg-zinc-50"><Settings size={16} /> Settings</Link>
                  <button role="menuitem" onClick={doLogout} className="flex w-full items-center gap-2.5 px-4 py-2.5 text-left text-sm text-red-600 hover:bg-red-50"><LogOut size={16} /> Log out</button>
                </div>
              )}
            </div>
          ) : (
            <Button to="/login" size="sm" className="min-h-10 px-4">Log in / Join free</Button>
          )}
          <button onClick={() => setOpen((o) => !o)} className={`grid h-11 w-11 place-items-center rounded-full lg:hidden ${transparent ? 'text-white hover:bg-white/10' : 'hover:bg-zinc-100'}`} aria-label="Menu" aria-expanded={open}>
            {open ? <X size={22} /> : <Menu size={22} />}
          </button>
        </div>
      </div>
      {open && (
        <nav className="border-t border-border bg-white px-4 py-3 lg:hidden" aria-label="Mobile">
          {[...PUBLIC_LINKS, { to: '/about', label: 'About' }].map((l) => (
            <NavLink key={l.to} to={l.to} className={({ isActive }) => `block rounded-lg px-3 py-3 font-semibold ${isActive ? 'bg-primary-soft text-primary' : 'text-ink'}`}>{l.label}</NavLink>
          ))}
        </nav>
      )}
    </header>
  );
}
