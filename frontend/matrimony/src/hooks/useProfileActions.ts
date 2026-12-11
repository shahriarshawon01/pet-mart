import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useNavigate } from 'react-router-dom';
import { toast } from 'sonner';
import { api, errorCode, errorMessage } from '@/lib/api';

/** Member actions on another profile. A QUOTA_EXCEEDED reply sends the member to the plans page. */
export function useProfileAction<V = void>(fn: (v: V) => Promise<{ message?: string }>, invalidate: string[][] = []) {
  const qc = useQueryClient();
  const navigate = useNavigate();
  return useMutation({
    mutationFn: fn,
    onSuccess: (res) => {
      if (res?.message) toast.success(res.message);
      invalidate.forEach((key) => qc.invalidateQueries({ queryKey: key }));
      qc.invalidateQueries({ queryKey: ['me'] });
    },
    onError: (err) => {
      if (errorCode(err) === 'QUOTA_EXCEEDED') {
        toast.error(errorMessage(err), { action: { label: 'See plans', onClick: () => navigate('/plans') } });
        return;
      }
      if ((err as { response?: { status?: number } })?.response?.status === 409) {
        toast.error('Create your profile first.', { action: { label: 'Create', onClick: () => navigate('/account/profile') } });
        return;
      }
      toast.error(errorMessage(err));
    },
  });
}

export const actions = {
  interest: (code: string, message?: string) => api.post(`/profiles/${code}/interest`, { message }),
  shortlist: (code: string, add: boolean) => (add ? api.post(`/profiles/${code}/shortlist`) : api.del(`/profiles/${code}/shortlist`)),
  contact: (code: string) => api.post(`/profiles/${code}/contact-request`),
  block: (code: string, add: boolean) => (add ? api.post(`/profiles/${code}/block`) : api.del(`/profiles/${code}/block`)),
  report: (code: string, reason_id: number, note?: string) => api.post(`/profiles/${code}/report`, { reason_id, note }),
};
