import type { LucideIcon } from 'lucide-react';
import { Facebook, Instagram, Linkedin, MessageCircle, Youtube } from 'lucide-react';

export interface SocialLink {
  key: string;
  label: string;
  href: string;
  Icon: LucideIcon;
}

/** Setting key → platform. Order here is the order in the footer. */
const PLATFORMS: { key: string; label: string; hosts: string[]; Icon: LucideIcon }[] = [
  { key: 'facebook_url', label: 'Facebook', hosts: ['facebook.com', 'fb.com', 'fb.me'], Icon: Facebook },
  { key: 'linkedin_url', label: 'LinkedIn', hosts: ['linkedin.com'], Icon: Linkedin },
  { key: 'youtube_url', label: 'YouTube', hosts: ['youtube.com', 'youtu.be'], Icon: Youtube },
  { key: 'instagram_url', label: 'Instagram', hosts: ['instagram.com'], Icon: Instagram },
];

function onHost(value: string, hosts: string[]): boolean {
  try {
    const url = new URL(value);
    if (url.protocol !== 'https:' && url.protocol !== 'http:') return false;
    const host = url.hostname.toLowerCase();
    return hosts.some((h) => host === h || host.endsWith(`.${h}`));
  } catch {
    return false;
  }
}

/** WhatsApp click-to-chat link; a local 01… number gets Bangladesh's 880 prefix. */
export function whatsappHref(value?: string | null): string | undefined {
  if (!value) return undefined;
  let digits = value.replace(/[^\d]/g, '');
  if (/^01\d{9}$/.test(digits)) digits = `88${digits}`;
  return /^\d{10,15}$/.test(digits) ? `https://wa.me/${digits}` : undefined;
}

/**
 * Social links that an admin filled in and that point to the right platform.
 * Anything empty or on the wrong site is left out, so the footer never shows a broken link.
 */
export function socialLinks(settings: Partial<Record<string, string | null>>): SocialLink[] {
  const links: SocialLink[] = [];
  for (const p of PLATFORMS) {
    const value = settings[p.key]?.trim();
    if (value && onHost(value, p.hosts)) links.push({ key: p.key, label: p.label, href: value, Icon: p.Icon });
  }
  const wa = whatsappHref(settings.whatsapp_number);
  if (wa) links.push({ key: 'whatsapp_number', label: 'WhatsApp', href: wa, Icon: MessageCircle });
  return links;
}
