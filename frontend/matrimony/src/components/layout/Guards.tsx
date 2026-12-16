import type { ReactNode } from 'react';
import { Navigate, useLocation } from 'react-router-dom';
import { useAuth } from '@/context/AuthContext';
import { safeRedirect } from '@/lib/api';

export function RequireAuth({ children }: { children: ReactNode }) {
  const { token } = useAuth();
  const loc = useLocation();
  if (!token) return <Navigate to={`/login?redirect=${encodeURIComponent(loc.pathname + loc.search)}`} replace />;
  return <>{children}</>;
}

export function GuestOnly({ children }: { children: ReactNode }) {
  const { token } = useAuth();
  const params = new URLSearchParams(useLocation().search);
  if (token) return <Navigate to={safeRedirect(params.get('redirect'))} replace />;
  return <>{children}</>;
}
