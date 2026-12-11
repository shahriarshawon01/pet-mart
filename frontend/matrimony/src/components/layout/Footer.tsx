import { Link } from 'react-router-dom';
import { Facebook, Mail, Phone, ShieldAlert } from 'lucide-react';
import { Brand } from './Brand';
import { SITE_NAME } from '@/lib/format';
import { safeUrl, useSettings } from '@/hooks/useSettings';

/** Text comes from admin → General settings (website: Matrimony), with defaults if a value is empty. */
export function Footer() {
  const s = useSettings();
  const col = 'space-y-2 text-sm text-white/70';
  const fb = safeUrl(s.facebook_url);
  return (
    <footer className="bg-ink text-white">
      <div className="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
        <div className="space-y-3">
          <Brand light />
          <p className="max-w-xs text-sm text-white/60">{s.footer_about || 'Moderated biodata, verified members and contact details shared only with consent.'}</p>
          <ul className="space-y-1.5 text-sm text-white/70">
            {s.contact_phone && <li><a href={`tel:${s.contact_phone}`} className="flex items-center gap-2 hover:text-white"><Phone size={15} />{s.contact_phone}</a></li>}
            {s.contact_email && <li><a href={`mailto:${s.contact_email}`} className="flex items-center gap-2 hover:text-white"><Mail size={15} />{s.contact_email}</a></li>}
            {fb && <li><a href={fb} target="_blank" rel="noopener noreferrer" className="flex items-center gap-2 hover:text-white"><Facebook size={15} />Facebook</a></li>}
          </ul>
        </div>
        <div><h3 className="mb-3 font-bold">Find a partner</h3><ul className={col}><li><Link to="/search?gender=female" className="hover:text-white">Brides</Link></li><li><Link to="/search?gender=male" className="hover:text-white">Grooms</Link></li><li><Link to="/plans" className="hover:text-white">Plans</Link></li><li><Link to="/stories" className="hover:text-white">Success stories</Link></li></ul></div>
        <div><h3 className="mb-3 font-bold">{s.footer_help_title || 'Help'}</h3><ul className={col}><li><Link to="/safety" className="hover:text-white">Safety tips</Link></li><li><Link to="/about" className="hover:text-white">About us</Link></li><li><Link to="/faq" className="hover:text-white">FAQ</Link></li><li><Link to="/terms" className="hover:text-white">Terms of use</Link></li><li><Link to="/privacy" className="hover:text-white">Privacy policy</Link></li></ul></div>
        {(s.footer_notice_title || s.footer_notice_text) && (
          <div className="rounded-xl bg-white/5 p-4 ring-1 ring-white/10">
            <h3 className="mb-2 flex items-center gap-2 font-bold"><ShieldAlert size={18} className="text-primary" />{s.footer_notice_title}</h3>
            <p className="text-sm text-white/70">{s.footer_notice_text}</p>
          </div>
        )}
      </div>
      <div className="border-t border-white/10 py-5 text-center text-xs text-white/50">© {new Date().getFullYear()} {s.footer_copyright || SITE_NAME}. All rights reserved.</div>
    </footer>
  );
}
