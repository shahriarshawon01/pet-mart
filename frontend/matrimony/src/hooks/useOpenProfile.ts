import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useQueryClient } from '@tanstack/react-query';
import { toast } from 'sonner';
import { api, errorCode, errorMessage, errorReason } from '@/lib/api';
import type { ProfileDetail } from '@/lib/types';
import { useAuth } from '@/context/AuthContext';

/** Below this many views left, the "view used" note turns into a warning. */
const LOW_VIEWS = 3;

/**
 * Where to send a member whom the server refused a full profile:
 * not logged in → login (then back here), no biodata → biodata editor,
 * no plan → plans, views used up → plans with the top-up packs.
 */
export function profileGate(err: unknown, code: string): { to: string; message: string } | null {
  switch (errorCode(err)) {
    case 'LOGIN_REQUIRED': return { to: `/login?redirect=${encodeURIComponent(`/profile/${code}`)}`, message: 'Please log in to open profiles.' };
    case 'PROFILE_REQUIRED': return { to: '/account/profile', message: errorMessage(err) };
    case 'QUOTA_EXCEEDED':
      return errorReason(err) === 'used_up'
        ? { to: '/plans?need=profile_view&reason=used_up', message: 'You have used all the profile views in your plan.' }
        : { to: '/plans?need=profile_view', message: 'Take a plan to open profiles.' };
    default: return null;
  }
}

export const profileQueryKey = (code: string, loggedIn: boolean) => ['profile', code, loggedIn];

/**
 * Loads a full profile. When this open spent a new profile view, says so once (reopening is free, so a refetch is silent).
 */
export async function fetchProfile(code: string): Promise<ProfileDetail> {
  const detail = (await api.get<ProfileDetail>(`/profiles/${code}`)).data;
  const credit = detail.view_credit;
  if (credit?.spent && credit.remaining !== null) {
    const text = `1 profile view used · ${credit.remaining} left`;
    if (credit.remaining <= LOW_VIEWS) toast.warning(text, { description: credit.remaining === 0 ? 'Add more views from the Plans page.' : 'You are running low on profile views.' });
    else toast(text);
  }
  return detail;
}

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
      await qc.fetchQuery({ queryKey: profileQueryKey(code, true), queryFn: () => fetchProfile(code), retry: false });
      qc.invalidateQueries({ queryKey: ['subscription'] });
      navigate(`/profile/${code}`);
    } catch (err) {
      const gate = profileGate(err, code);
      if (gate) { toast.info(gate.message); navigate(gate.to); } else toast.error(errorMessage(err));
    } finally { setOpening(null); }
  };

  return { open, opening };
}
