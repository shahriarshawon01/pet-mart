import { useQuery } from '@tanstack/react-query';
import { http } from '@/lib/api';

/** Public site settings edited in the admin panel (General settings, website = Matrimony). */
export type Settings = Partial<Record<
  'site_name' | 'site_tagline' | 'home_hero_banner' | 'home_hero_badge' | 'home_hero_title' | 'home_hero_subtitle' |
  'contact_phone' | 'contact_email' | 'facebook_url' | 'linkedin_url' | 'youtube_url' | 'instagram_url' | 'whatsapp_number' | 'footer_about' | 'footer_help_title' | 'footer_notice_title' | 'footer_notice_text' | 'footer_copyright',
  string | null>>;

export function useSettings() {
  const q = useQuery({
    queryKey: ['settings'],
    queryFn: () => http.get<{ data: Settings }>('/settings').then((r) => r.data.data || {}),
    staleTime: 5 * 60_000,
  });
  return q.data || {};
}

/** Only http(s) links from settings are rendered as hrefs. */
export const safeUrl = (u?: string | null) => (u && /^https?:\/\//i.test(u) ? u : undefined);
