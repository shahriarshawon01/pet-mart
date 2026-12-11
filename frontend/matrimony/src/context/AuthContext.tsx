import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { api, getToken, setToken } from '@/lib/api';
import type { Me } from '@/lib/types';

interface AuthValue {
  token: string | null;
  me: Me | undefined;
  loading: boolean;
  login: (token: string) => void;
  logout: () => Promise<void>;
  refresh: () => Promise<unknown>;
}

const AuthContext = createContext<AuthValue | null>(null);

export function AuthProvider({ children }: { children: ReactNode }) {
  const qc = useQueryClient();
  const [token, setTok] = useState<string | null>(getToken());

  const meQuery = useQuery({
    queryKey: ['me'],
    queryFn: () => api.get<Me>('/me').then((r) => r.data),
    enabled: !!token,
    staleTime: 30_000,
  });

  useEffect(() => {
    const onLogout = () => { setTok(null); qc.clear(); };
    window.addEventListener('biye:logout', onLogout);
    return () => window.removeEventListener('biye:logout', onLogout);
  }, [qc]);

  const login = useCallback((t: string) => { setToken(t); setTok(t); qc.clear(); }, [qc]);

  const logout = useCallback(async () => {
    try { await api.post('/auth/logout'); } catch { /* token may already be gone */ }
    setToken(null);
    setTok(null);
    qc.clear();
  }, [qc]);

  const value = useMemo<AuthValue>(() => ({
    token,
    me: token ? meQuery.data : undefined,
    loading: !!token && meQuery.isLoading,
    login,
    logout,
    refresh: () => qc.invalidateQueries({ queryKey: ['me'] }),
  }), [token, meQuery.data, meQuery.isLoading, login, logout, qc]);

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  const ctx = useContext(AuthContext);
  if (!ctx) throw new Error('useAuth must be used inside AuthProvider');
  return ctx;
}
