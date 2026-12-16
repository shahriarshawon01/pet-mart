import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useQueryClient } from '@tanstack/react-query';
import { toast } from 'sonner';
import { api, errorCode, errorMessage } from '@/lib/api';
import type { ProfileDetail } from '@/lib/types';
import { useAuth } from '@/context/AuthContext';

/**
 * Where to send a member whom the server refused a full profile:
 * not logged in → login (then back here), no biodata → biodata editor, no plan or no views left → plans.
 */
export function profileGate(err: unknown, code: string): { to: string; message: string } | null {
  switch (errorCode(err)) {
    case 'LOGIN_REQUIRED': return { to: `/login?redirect=${encodeURIComponent(`/profile/${code}`)}`, message: 'Please log in to open profiles.' };
    case 'PROFILE_REQUIRED': return { to: '/account/profile', message: errorMessage(err) };
    case 'QUOTA_EXCEEDED': return { to: '/plans?need=profile_view', message: 'Take a plan to open profiles.' };
    default: return null;
  }
}

export const profileQueryKey = (code: string, loggedIn: boolean) => ['profile', code, loggedIn];

/**
 * Card click: asks the server first (this spends a profile view only when it is allowed), then opens the profile
 * or sends the member to the plans page. No flash of a profile page the member cannot see.
 */
export function useOpenProfile() {
  const { token } = useAuth();
  const navigate = useNavigate();
  const qc = useQueryClient();
  const [opening, setOpening] = useState<string | null>(null);

  const open = async (code: string) => {
    if (!token) { navigate(`/login?redirect=${encodeURIComponent(`/profile/${code}`)}`); return; }
    if (opening) return;
    setOpening(code);
    try {
      await qc.fetchQuery({ queryKey: profileQueryKey(code, true), queryFn: () => api.get<ProfileDetail>(`/profiles/${code}`).then((r) => r.data), retry: false });
      navigate(`/profile/${code}`);
    } catch (err) {
      const gate = profileGate(err, code);
      if (gate) { toast.info(gate.message); navigate(gate.to); } else toast.error(errorMessage(err));
    } finally { setOpening(null); }
  };

  return { open, opening };
}
