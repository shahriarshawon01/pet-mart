import { useState, type FormEvent } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { ArrowLeft, Smartphone } from 'lucide-react';
import { toast } from 'sonner';
import { api, errorMessage, fieldErrors, safeRedirect } from '@/lib/api';
import { useAuth } from '@/context/AuthContext';
import { useTitle } from '@/hooks/useTitle';
import { Button } from '@/components/ui/Button';
import { Checkbox, Input } from '@/components/ui/Field';
import { Brand } from '@/components/layout/Brand';
import { PhoneInput } from '@/components/ui/PhoneInput';
import { phoneError } from '@/lib/phone';

export default function Login() {
  useTitle('Log in');
  const { login } = useAuth();
  const navigate = useNavigate();
  const [params] = useSearchParams();
  const [step, setStep] = useState<'phone' | 'code'>('phone');
  const [phone, setPhone] = useState('');
  const [isNew, setIsNew] = useState(false);
  const [form, setForm] = useState({ code: '', name: '', accept_terms: false });
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [busy, setBusy] = useState(false);

  const requestCode = async (e?: FormEvent) => {
    e?.preventDefault();
    const bad = phoneError(phone);
    if (bad) { setErrors({ phone: bad }); return; }
    setBusy(true); setErrors({});
    try {
      const res = await api.post<{ is_new: boolean; dev_code?: string }>('/auth/request-otp', { phone });
      setIsNew(res.data.is_new);
      // Until the SMS gateway is live the server sends the fixed test code; pre-fill it.
      setForm((f) => ({ ...f, code: res.data.dev_code || '' }));
      setStep('code');
      toast.success(res.message || 'Code sent.');
    } catch (err) {
      setErrors({ phone: errorMessage(err) });
    } finally { setBusy(false); }
  };

  const verify = async (e: FormEvent) => {
    e.preventDefault();
    setBusy(true); setErrors({});
    try {
      const res = await api.post<{ token: string; has_profile: boolean }>('/auth/verify-otp', { phone, ...form });
      login(res.data.token);
      toast.success('Welcome!');
      navigate(res.data.has_profile ? safeRedirect(params.get('redirect')) : '/account/profile', { replace: true });
    } catch (err) {
      const fe = fieldErrors(err);
      setErrors(Object.keys(fe).length ? fe : { code: errorMessage(err) });
    } finally { setBusy(false); }
  };

  return (
    <div className="grid min-h-[calc(100vh-4rem)] place-items-center px-4 py-10">
      <div className="w-full max-w-md rounded-2xl border border-border bg-white p-6 shadow-[var(--shadow-md)] sm:p-8">
        <div className="mb-6 flex justify-center"><Brand /></div>
        {step === 'phone' ? (
          <form onSubmit={requestCode} className="space-y-5" noValidate>
            <div className="text-center"><h1 className="text-2xl font-extrabold">Log in or join free</h1><p className="mt-1 text-sm text-muted">We will send a 6-digit code to your mobile by SMS.</p></div>
            <PhoneInput label="Mobile number" value={phone} onValue={setPhone} error={errors.phone} hint="11 digits, e.g. 01712345678" required />
            <Button type="submit" block size="lg" loading={busy} icon={<Smartphone size={18} />} disabled={phone.length !== 11}>Send code</Button>
          </form>
        ) : (
          <form onSubmit={verify} className="space-y-5" noValidate>
            <button type="button" onClick={() => setStep('phone')} className="flex items-center gap-1 text-sm font-semibold text-muted hover:text-ink"><ArrowLeft size={16} /> Change number</button>
            <div><h1 className="text-2xl font-extrabold">Enter the code</h1><p className="mt-1 text-sm text-muted">Sent to <strong className="text-ink">{phone}</strong>.</p></div>
            <Input label="6-digit code" inputMode="numeric" autoComplete="one-time-code" maxLength={6} value={form.code} onChange={(e) => setForm({ ...form, code: e.target.value.replace(/\D/g, '') })} error={errors.code} required className="[&_input]:text-center [&_input]:text-xl [&_input]:tracking-[0.5em]" />
            {isNew && (
              <>
                <Input label="Your name" autoComplete="name" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} error={errors.name} hint="Only used for your account. You can set the biodata name later." />
                <div>
                  <Checkbox checked={form.accept_terms} onChange={(e) => setForm({ ...form, accept_terms: e.target.checked })}
                    label={<>I agree to the <Link to="/terms" target="_blank" className="font-semibold text-primary underline">terms of use</Link> and <Link to="/privacy" target="_blank" className="font-semibold text-primary underline">privacy policy</Link>.</>} />
                  {errors.accept_terms && <p className="mt-1 text-sm text-red-600">Please accept to continue.</p>}
                </div>
              </>
            )}
            <Button type="submit" block size="lg" loading={busy} disabled={form.code.length !== 6}>{isNew ? 'Create account' : 'Log in'}</Button>
            <p className="text-center text-sm text-muted">Did not get it? <button type="button" disabled={busy} onClick={() => requestCode()} className="font-semibold text-primary">Send again</button></p>
          </form>
        )}
      </div>
    </div>
  );
}
