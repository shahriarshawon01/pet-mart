import { useState, type FormEvent, type ReactNode } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { ArrowLeft, Eye, EyeOff, Smartphone } from 'lucide-react';
import { toast } from 'sonner';
import { api, errorCode, errorMessage, fieldErrors, safeRedirect } from '@/lib/api';
import { useAuth } from '@/context/AuthContext';
import { useTitle } from '@/hooks/useTitle';
import { Button } from '@/components/ui/Button';
import { Checkbox, Input } from '@/components/ui/Field';
import { Brand } from '@/components/layout/Brand';
import { PhoneInput } from '@/components/ui/PhoneInput';
import { phoneError } from '@/lib/phone';

type LoggedIn = { token: string; has_profile: boolean };

/** After any successful login: store the token, then go back where the member came from (or to the biodata form). */
function useFinishLogin() {
  const { login } = useAuth();
  const navigate = useNavigate();
  const [params] = useSearchParams();
  return (data: LoggedIn, message: string) => {
    login(data.token);
    toast.success(message);
    navigate(data.has_profile ? safeRedirect(params.get('redirect')) : '/account/profile', { replace: true });
  };
}

function TermsBox({ checked, onChange, error }: { checked: boolean; onChange: (v: boolean) => void; error?: string }) {
  return (
    <div>
      <Checkbox checked={checked} onChange={(e) => onChange(e.target.checked)}
        label={<>I agree to the <Link to="/terms" target="_blank" className="font-semibold text-primary underline">terms of use</Link> and <Link to="/privacy" target="_blank" className="font-semibold text-primary underline">privacy policy</Link>.</>} />
      {error && <p className="mt-1 text-sm text-red-600">Please accept to continue.</p>}
    </div>
  );
}

function PasswordInput({ label, value, onValue, error, hint, autoComplete, placeholder }: { label: string; value: string; onValue: (v: string) => void; error?: string; hint?: string; autoComplete: string; placeholder: string }) {
  const [show, setShow] = useState(false);
  return (
    <div className="relative">
      <Input label={label} placeholder={placeholder} type={show ? 'text' : 'password'} autoComplete={autoComplete} value={value} onChange={(e) => onValue(e.target.value)} error={error} hint={hint} required className="[&_input]:pr-11" />
      <button type="button" onClick={() => setShow(!show)} aria-label={show ? 'Hide password' : 'Show password'} className="absolute right-2 top-[30px] grid h-9 w-9 place-items-center rounded-md text-muted hover:text-ink">
        {show ? <EyeOff size={18} /> : <Eye size={18} />}
      </button>
    </div>
  );
}

/** Phone + password. Members from Pet Hub use the same account and accept these terms on their first login here. */
function PasswordLogin({ footer }: { footer: ReactNode }) {
  const finish = useFinishLogin();
  const [form, setForm] = useState({ phone: '', password: '', accept_terms: false });
  const [needTerms, setNeedTerms] = useState(false);
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [busy, setBusy] = useState(false);

  const submit = async (e: FormEvent) => {
    e.preventDefault();
    const bad = phoneError(form.phone);
    if (bad) { setErrors({ phone: bad }); return; }
    setBusy(true); setErrors({});
    try {
      const res = await api.post<LoggedIn>('/auth/login', form);
      finish(res.data, 'Welcome back!');
    } catch (err) {
      if (errorCode(err) === 'TERMS_REQUIRED') { setNeedTerms(true); setErrors(needTerms ? { accept_terms: 'required' } : {}); toast.info('Please accept the terms to use this site with your account.'); }
      else { const fe = fieldErrors(err); setErrors(Object.keys(fe).length ? fe : { password: errorMessage(err) }); }
    } finally { setBusy(false); }
  };

  return (
    <form onSubmit={submit} className="space-y-5" noValidate>
      <PhoneInput label="Mobile number" value={form.phone} onValue={(phone) => setForm({ ...form, phone })} error={errors.phone} hint="11 digits, e.g. 01712345678" required />
      <PasswordInput label="Password" placeholder="Enter your password" autoComplete="current-password" value={form.password} onValue={(password) => setForm({ ...form, password })} error={errors.password} />
      {needTerms && <TermsBox checked={form.accept_terms} onChange={(accept_terms) => setForm({ ...form, accept_terms })} error={errors.accept_terms} />}
      <Button type="submit" block size="lg" loading={busy} disabled={form.phone.length !== 11 || !form.password}>Log in</Button>
      <p className="text-center text-sm text-muted">Forgot your password? Call us using the number at the bottom of the page and we will reset it.</p>
      {footer}
    </form>
  );
}

function Register({ footer }: { footer: ReactNode }) {
  const finish = useFinishLogin();
  const [form, setForm] = useState({ name: '', phone: '', password: '', password_confirmation: '', accept_terms: false });
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [busy, setBusy] = useState(false);

  const submit = async (e: FormEvent) => {
    e.preventDefault();
    const local: Record<string, string> = {};
    const bad = phoneError(form.phone);
    if (bad) local.phone = bad;
    if (form.password.length < 8) local.password = 'Use at least 8 characters.';
    else if (form.password !== form.password_confirmation) local.password_confirmation = 'The two passwords do not match.';
    if (!form.accept_terms) local.accept_terms = 'required';
    if (Object.keys(local).length) { setErrors(local); return; }
    setBusy(true); setErrors({});
    try {
      const res = await api.post<LoggedIn>('/auth/register', form);
      finish(res.data, 'Welcome! Your account is ready.');
    } catch (err) {
      const fe = fieldErrors(err);
      setErrors(Object.keys(fe).length ? fe : { phone: errorMessage(err) });
    } finally { setBusy(false); }
  };

  return (
    <form onSubmit={submit} className="space-y-5" noValidate>
      <Input label="Your name" placeholder="e.g. Nusrat Jahan" autoComplete="name" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} error={errors.name} hint="Only used for your account. You can set the biodata name later." required />
      <PhoneInput label="Mobile number" value={form.phone} onValue={(phone) => setForm({ ...form, phone })} error={errors.phone} hint="11 digits, e.g. 01712345678" required />
      <PasswordInput label="Password" placeholder="Choose a password" autoComplete="new-password" value={form.password} onValue={(password) => setForm({ ...form, password })} error={errors.password} hint="At least 8 characters." />
      <PasswordInput label="Password again" placeholder="Type the same password again" autoComplete="new-password" value={form.password_confirmation} onValue={(password_confirmation) => setForm({ ...form, password_confirmation })} error={errors.password_confirmation} />
      <TermsBox checked={form.accept_terms} onChange={(accept_terms) => setForm({ ...form, accept_terms })} error={errors.accept_terms} />
      <Button type="submit" block size="lg" loading={busy}>Create account</Button>
      {footer}
    </form>
  );
}

export default function Login() {
  useTitle('Log in');
  const options = useQuery({ queryKey: ['auth-options'], queryFn: () => api.get<{ otp: boolean }>('/auth/options').then((r) => r.data), staleTime: Infinity });
  const [mode, setMode] = useState<'login' | 'register' | 'otp'>('login');
  const otp = !!options.data?.otp;
  const tab = (m: typeof mode, text: string) => (
    <button type="button" role="tab" aria-selected={mode === m} onClick={() => setMode(m)}
      className={`min-h-10 flex-1 rounded-lg text-sm font-semibold ${mode === m ? 'bg-white text-ink shadow-sm' : 'text-muted hover:text-ink'}`}>{text}</button>
  );
  const smsLink = otp && <p className="text-center text-sm"><button type="button" onClick={() => setMode('otp')} className="font-semibold text-primary">Log in with an SMS code instead</button></p>;

  return (
    <div className="grid min-h-[calc(100vh-4rem)] place-items-center px-4 py-10">
      <div className="w-full max-w-md rounded-2xl border border-border bg-white p-6 shadow-[var(--shadow-md)] sm:p-8">
        <div className="mb-6 flex justify-center"><Brand /></div>
        {mode === 'otp' ? <OtpLogin onBack={() => setMode('login')} /> : (
          <>
            <div className="mb-5 flex gap-1 rounded-xl bg-zinc-100 p-1" role="tablist">{tab('login', 'Log in')}{tab('register', 'Create account')}</div>
            {mode === 'login' ? <PasswordLogin footer={smsLink} /> : <Register footer={smsLink} />}
          </>
        )}
      </div>
    </div>
  );
}

/** Phone + SMS code. Shown only when the server has SMS login on (an SMS gateway is live). */
function OtpLogin({ onBack }: { onBack: () => void }) {
  const finish = useFinishLogin();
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
      const res = await api.post<LoggedIn>('/auth/verify-otp', { phone, ...form });
      finish(res.data, 'Welcome!');
    } catch (err) {
      const fe = fieldErrors(err);
      setErrors(Object.keys(fe).length ? fe : { code: errorMessage(err) });
    } finally { setBusy(false); }
  };

  return (
    <>
        {step === 'phone' ? (
          <form onSubmit={requestCode} className="space-y-5" noValidate>
            <div className="text-center"><h1 className="text-2xl font-extrabold">Log in or join free</h1><p className="mt-1 text-sm text-muted">We will send a 6-digit code to your mobile by SMS.</p></div>
            <PhoneInput label="Mobile number" value={phone} onValue={setPhone} error={errors.phone} hint="11 digits, e.g. 01712345678" required />
            <Button type="submit" block size="lg" loading={busy} icon={<Smartphone size={18} />} disabled={phone.length !== 11}>Send code</Button>
            <p className="text-center text-sm"><button type="button" onClick={onBack} className="font-semibold text-primary">Log in with your password instead</button></p>
          </form>
        ) : (
          <form onSubmit={verify} className="space-y-5" noValidate>
            <button type="button" onClick={() => setStep('phone')} className="flex items-center gap-1 text-sm font-semibold text-muted hover:text-ink"><ArrowLeft size={16} /> Change number</button>
            <div><h1 className="text-2xl font-extrabold">Enter the code</h1><p className="mt-1 text-sm text-muted">Sent to <strong className="text-ink">{phone}</strong>.</p></div>
            <Input label="6-digit code" inputMode="numeric" autoComplete="one-time-code" maxLength={6} value={form.code} onChange={(e) => setForm({ ...form, code: e.target.value.replace(/\D/g, '') })} error={errors.code} required className="[&_input]:text-center [&_input]:text-xl [&_input]:tracking-[0.5em]" />
            {isNew && (
              <>
                <Input label="Your name" placeholder="e.g. Nusrat Jahan" autoComplete="name" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} error={errors.name} hint="Only used for your account. You can set the biodata name later." />
                <TermsBox checked={form.accept_terms} onChange={(accept_terms) => setForm({ ...form, accept_terms })} error={errors.accept_terms} />
              </>
            )}
            <Button type="submit" block size="lg" loading={busy} disabled={form.code.length !== 6}>{isNew ? 'Create account' : 'Log in'}</Button>
            <p className="text-center text-sm text-muted">Did not get it? <button type="button" disabled={busy} onClick={() => requestCode()} className="font-semibold text-primary">Send again</button></p>
          </form>
        )}
    </>
  );
}
