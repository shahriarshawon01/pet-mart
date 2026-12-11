import { useQuery } from '@tanstack/react-query';
import { api } from '@/lib/api';
import type { Lookups } from '@/lib/types';

/** Form and filter options. Changes rarely, so cached for the session. */
export function useLookups() {
  return useQuery({ queryKey: ['lookups'], queryFn: () => api.get<Lookups>('/lookups').then((r) => r.data), staleTime: Infinity, gcTime: Infinity });
}
