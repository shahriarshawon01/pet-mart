import { Link } from 'react-router-dom';
import { BadgeCheck, Mail, Phone, ShieldAlert } from 'lucide-react';
import { Brand } from './Brand';
import { SITE_NAME } from '@/lib/format';
import { useSettings } from '@/hooks/useSettings';
import { socialLinks } from '@/lib/socialLinks';

/**
 * Same layout as the Pet Hub footer. Text comes from admin → General settings (website: Matrimonial),
 * with defaults if a value is empty: footer_about, footer_help_title, contact_phone, contact_email,
 * social links (facebook_url, linkedin_url, youtube_url, instagram_url, whatsapp_number), footer_notice_title, footer_notice_text, footer_copyright.
 */
export function Footer() {
  const s = useSettings();
  const social = socialLinks(s);
  const heading = 'mb-4 text-sm font-bold uppercase tracking-wider text-white';
  const list = 'space-y-2.5 text-sm';
  const link = 'inline-block transition-colors hover:text-primary';

  return (
    <footer className="border-t border-zinc-800 bg-ink text-zinc-300 print:hidden">
      <div className="mx-auto grid max-w-7xl gap-8 px-4 py-12 sm:px-6 md:grid-cols-2 lg:grid-cols-4 lg:gap-12 lg:px-8 lg:py-16">
        <div className="space-y-4">
          <Brand light />
          <p className="whitespace-pre-line text-sm leading-relaxed text-zinc-400">{s.footer_about || 'Moderated biodata, verified members and contact details shared only with consent.'}</p>
          <p className="flex items-center gap-2 text-xs font-medium text-primary"><BadgeCheck size={16} /> Every profile reviewed by our team</p>
        </div>

        <div>
          <h3 className={heading}>Find a partner</h3>
          <ul className={list}>
            <li><Link to="/search?gender=female" className={link}>Brides</Link></li>
            <li><Link to="/search?gender=male" className={link}>Grooms</Link></li>
            <li><Link to="/plans" className={link}>Membership plans</Link></li>
            <li><Link to="/stories" className={link}>Success stories</Link></li>
          </ul>
        </div>

        <div>
          <h3 className={heading}>Trust &amp; platform</h3>
          <ul className={list}>
            <li><Link to="/about" className={link}>About us</Link></li>
            <li><Link to="/safety" className={link}>Safety tips</Link></li>
            <li><Link to="/faq" className={link}>FAQ</Link></li>
            <li><Link to="/terms" className={link}>Terms of use</Link></li>
            <li><Link to="/privacy" className={link}>Privacy policy</Link></li>
          </ul>
        </div>

        <div>
          <h3 className={heading}>{s.footer_help_title || 'Help & verification'}</h3>
          <ul className="mb-5 space-y-3 text-sm">
            {s.contact_phone && <li><a href={`tel:${s.contact_phone}`} className="flex items-center gap-3 hover:text-primary"><Phone size={16} className="shrink-0 text-primary" />{s.contact_phone}</a></li>}
            {s.contact_email && <li><a href={`mailto:${s.contact_email}`} className="flex items-center gap-3 break-all hover:text-primary"><Mail size={16} className="shrink-0 text-primary" />{s.contact_email}</a></li>}
          </ul>
          {social.length > 0 && (
            <ul className="mb-5 flex flex-wrap gap-2" aria-label="Social media">
              {social.map(({ key, label, href, Icon }) => (
                <li key={key}>
                  <a
                    href={href}
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label={label}
                    title={label}
                    className="flex h-9 w-9 items-center justify-center rounded-full border border-zinc-700 text-zinc-300 transition-colors hover:border-primary hover:bg-primary hover:text-white"
                  >
                    <Icon size={16} aria-hidden="true" />
                  </a>
                </li>
              ))}
            </ul>
          )}
          {(s.footer_notice_title || s.footer_notice_text) && (
            <div className="rounded-xl border border-zinc-700/60 bg-zinc-800/50 p-4">
              <p className="mb-1 flex items-center gap-2 text-sm font-semibold text-white"><ShieldAlert size={16} className="text-primary" />{s.footer_notice_title}</p>
              <p className="text-xs leading-relaxed text-zinc-400">{s.footer_notice_text}</p>
            </div>
          )}
        </div>
      </div>

      <div className="border-t border-zinc-800">
        <div className="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-4 py-5 text-xs text-zinc-500 sm:flex-row sm:px-6 lg:px-8">
          <p>© {new Date().getFullYear()} {s.footer_copyright || SITE_NAME}. All rights reserved.</p>
          <nav className="flex gap-5" aria-label="Legal">
            <Link to="/safety" className="hover:text-zinc-300">Safety</Link>
            <Link to="/terms" className="hover:text-zinc-300">Terms</Link>
            <Link to="/privacy" className="hover:text-zinc-300">Privacy</Link>
          </nav>
        </div>
      </div>
    </footer>
  );
}
