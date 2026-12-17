import { useEffect, useState } from 'react';
import { useNavigate, useSearchParams } from 'react-router-dom';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Check, Clock, Copy, ImageUp, Lock, Plus } from 'lucide-react';
import { toast } from 'sonner';
import { api, errorMessage, fieldErrors } from '@/lib/api';
import type { PaymentMethod, Plan } from '@/lib/types';
import { money } from '@/lib/format';
import { useAuth } from '@/context/AuthContext';
import { useTitle } from '@/hooks/useTitle';
import { Container, PageTitle } from '@/components/ui/Container';
import { Button } from '@/components/ui/Button';
import { EmptyState, ErrorState, Skeleton } from '@/components/ui/Card';
import { Input } from '@/components/ui/Field';
import { Modal } from '@/components/ui/Modal';
import { PhoneInput } from '@/components/ui/PhoneInput';
import { phoneError } from '@/lib/phone';

const featureText = (f: Plan['features'][number]) => (f.type === 'boolean' ? f.name : `${f.quota === null ? 'Unlimited' : f.quota} ${f.name.toLowerCase()}`);

export function PlanGrid({ plans, onChoose }: { plans: Plan[]; onChoose?: (p: Plan) => void }) {
  const navigate = useNavigate();
  const popular = plans.length >= 3 ? plans[Math.floor(plans.length / 2)].id : null;
  return (
    <div className="mx-auto grid max-w-5xl gap-5 md:grid-cols-3">
      {plans.map((p) => (
        <div key={p.id} className={`relative flex flex-col rounded-2xl border bg-white p-6 ${p.id === popular ? 'border-primary shadow-[var(--shadow-lg)] ring-1 ring-primary' : 'border-border'}`}>
          {p.id === popular && <span className="absolute -top-3 left-6 rounded-full bg-primary px-3 py-0.5 text-xs font-bold text-white">Most popular</span>}
          <h3 className="text-lg font-bold">{p.name}</h3>
          <p className="mt-2"><span className="text-3xl font-extrabold">{money(p.price, p.currency)}</span><span className="text-sm text-muted"> / {p.duration_days ? `${p.duration_days} days` : 'lifetime'}</span></p>
          {p.description && <p className="mt-2 text-sm text-muted">{p.description}</p>}
          <ul className="my-5 space-y-2 text-sm">{p.features.map((f) => <li key={f.key} className="flex gap-2"><Check size={18} className="shrink-0 text-primary" />{featureText(f)}</li>)}</ul>
          <Button className="mt-auto" variant={p.id === popular ? 'primary' : 'outline'} onClick={() => (onChoose ? onChoose(p) : navigate('/plans'))}>Choose {p.name}</Button>
        </div>
      ))}
    </div>
  );
}

/** Top-up packs: extra credits added to the running plan. Only a member with a paid plan can buy one. */
function PackGrid({ packs, canBuy, onChoose }: { packs: Plan[]; canBuy: boolean; onChoose: (p: Plan) => void }) {
  return (
    <section className="mx-auto mt-10 max-w-5xl" aria-labelledby="packs-title">
      <h2 id="packs-title" className="text-xl font-extrabold">Need more?</h2>
      <p className="mt-1 text-sm text-muted">{canBuy ? 'Add extra credits to your current plan. Your plan end date does not change.' : 'Extra credits can be added once you have a paid plan.'}</p>
      <div className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        {packs.map((p) => (
          <div key={p.id} className="flex items-center gap-4 rounded-2xl border border-border bg-white p-5">
            <span className="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-primary-soft text-primary"><Plus size={20} /></span>
            <div className="min-w-0 flex-1">
              <h3 className="font-bold">{p.name}</h3>
              <p className="text-sm text-muted">{money(p.price, p.currency)}</p>
            </div>
            <Button size="sm" variant="outline" disabled={!canBuy} onClick={() => onChoose(p)}>Add</Button>
          </div>
        ))}
      </div>
    </section>
  );
}

/** Brand colour per mobile-banking key; unknown keys fall back to the site colour. */
const METHOD_COLOUR: Record<string, string> = { bkash: '#E2136E', nagad: '#EC1C24', rocket: '#8C3494' };

/** Official logos, taken from each provider's own website (bkash.com, nagad.com.bd, dutchbanglabank.com). */
const METHOD_LOGO: Record<string, string> = {
  bkash: '/brand/payments/bkash.svg',
  nagad: '/brand/payments/nagad.png',
  rocket: '/brand/payments/rocket.png',
};

/** Logo of a payment method; a method added later in admin falls back to public/brand/payments/<key>.png, then to nothing. */
function MethodLogo({ m }: { m: PaymentMethod }) {
  const [failed, setFailed] = useState(false);
  if (failed) return null;
  return (
    <span className="grid h-11 w-[84px] shrink-0 place-items-center rounded-lg bg-white px-1.5 ring-1 ring-border">
      <img src={METHOD_LOGO[m.key] || `/brand/payments/${m.key}.png`} alt="" aria-hidden="true" onError={() => setFailed(true)}
        className={`max-h-8 max-w-full object-contain ${m.available ? '' : 'grayscale'}`} />
    </span>
  );
}

function PaymentModal({ plan, onClose }: { plan: Plan | null; onClose: () => void }) {
  const qc = useQueryClient();
  const navigate = useNavigate();
  const methods = useQuery({ queryKey: ['payment-methods'], queryFn: () => api.get<PaymentMethod[]>('/payment-methods').then((r) => r.data), enabled: !!plan });
  const [methodId, setMethodId] = useState<number | null>(null);
  const [form, setForm] = useState({ sender_number: '', transaction_id: '' });
  const [file, setFile] = useState<File | null>(null);
  const [preview, setPreview] = useState<string | null>(null);
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [busy, setBusy] = useState(false);
  // Opens on the first available method (bKash), so the number shows straight away; tapping another switches it.
  const method = methods.data?.find((m) => m.id === methodId && m.available) || methods.data?.find((m) => m.available) || null;

  useEffect(() => { if (!file) { setPreview(null); return; } const url = URL.createObjectURL(file); setPreview(url); return () => URL.revokeObjectURL(url); }, [file]);
  useEffect(() => { if (!plan) { setMethodId(null); setErrors({}); } }, [plan]);

  const submit = async () => {
    if (!plan || !method) return;
    const bad = phoneError(form.sender_number);
    if (bad) { setErrors({ sender_number: bad }); return; }
    const fd = new FormData();
    fd.append('plan_id', String(plan.id));
    fd.append('payment_method_id', String(method.id));
    fd.append('sender_number', form.sender_number.trim());
    fd.append('transaction_id', form.transaction_id.trim());
    if (file) fd.append('screenshot', file);
    setBusy(true); setErrors({});
    try {
      const res = await api.post<{ invoice_no: string }>('/payments', fd);
      toast.success(res.message || 'Payment submitted.');
      qc.invalidateQueries({ queryKey: ['orders'] });
      onClose();
      navigate('/account/plan');
    } catch (err) {
      const fe = fieldErrors(err);
      setErrors(fe);
      if (!Object.keys(fe).length) toast.error(errorMessage(err));
    } finally { setBusy(false); }
  };

  const copy = (text: string) => navigator.clipboard?.writeText(text).then(() => toast.success('Number copied.'));

  return (
    <Modal open={!!plan} onClose={onClose} title={plan ? `Pay for ${plan.name}` : ''} size="lg"
      footer={method && <Button loading={busy} disabled={!form.sender_number || !form.transaction_id} onClick={submit}>Submit payment</Button>}>
      {methods.isLoading ? <Skeleton className="h-40" /> : !methods.data?.length ? (
        <EmptyState title="Online payment is not open yet" text="Please contact support to upgrade your plan." />
      ) : plan && (
        <div className="space-y-5">
          <div>
            <p className="mb-2 text-sm font-semibold">Choose how you will pay <span className="font-normal text-muted">· {money(plan.price, plan.currency)}</span></p>
            <div className="grid gap-2 sm:grid-cols-3 sm:gap-3" role="radiogroup" aria-label="Payment method">
              {methods.data.map((m) => {
                const active = m.id === method?.id;
                const colour = METHOD_COLOUR[m.key] || 'var(--color-primary)';
                return (
                  <button key={m.id} type="button" role="radio" aria-checked={active} aria-label={m.display_name} disabled={!m.available} onClick={() => setMethodId(m.id)}
                    style={active ? { borderColor: colour, boxShadow: `0 0 0 1px ${colour}`, backgroundColor: `color-mix(in srgb, ${colour} 6%, white)` } : undefined}
                    className={`relative flex min-h-16 items-center gap-3 rounded-xl border-2 bg-white p-2.5 text-left transition disabled:cursor-not-allowed disabled:opacity-50 ${active ? '' : 'border-border hover:border-zinc-300'}`}>
                    <MethodLogo m={m} />
                    <span className="min-w-0">
                      <span className="block truncate font-bold text-ink" style={{ color: active ? colour : undefined }}>{m.display_name}</span>
                      <span className="block text-[11px] text-muted">{!m.available ? 'Not available now' : m.account_type === 'merchant' ? 'Payment' : 'Send Money'}</span>
                    </span>
                    {active && <span className="absolute right-2 top-2 grid h-5 w-5 place-items-center rounded-full text-white" style={{ backgroundColor: colour }}><Check size={13} strokeWidth={3} /></span>}
                  </button>
                );
              })}
            </div>
          </div>

          {!methods.data.some((m) => m.available) ? <p className="rounded-xl bg-zinc-50 p-4 text-center text-sm text-muted">Online payment is not open yet. Please contact support to upgrade your plan.</p> : !method ? null : (
            <>
              <div className="rounded-xl border p-4" style={{ borderColor: METHOD_COLOUR[method.key] || undefined }}>
                <div className="flex items-center gap-3"><MethodLogo m={method} /><p className="text-sm text-muted">{method.display_name} number ({method.account_type === 'merchant' ? 'merchant' : 'personal'})</p></div>
                <div className="mt-1 flex flex-wrap items-center gap-3">
                  <span className="break-all font-mono text-2xl font-extrabold tracking-wide">{method.account_number}</span>
                  <button type="button" onClick={() => copy(method.account_number || '')} className="inline-flex min-h-9 items-center gap-1 rounded-lg bg-white px-3 text-sm font-semibold ring-1 ring-border hover:bg-zinc-50"><Copy size={14} /> Copy</button>
                </div>
                <ol className="mt-3 list-decimal space-y-1 pl-5 text-sm">
                  <li>Open {method.display_name} and use <strong>{method.account_type === 'merchant' ? 'Payment' : 'Send Money'}</strong>.</li>
                  <li>Send exactly <strong>{money(plan.price, plan.currency)}</strong> to the number above.</li>
                  <li>Enter your number and the Transaction ID (TrxID) below.</li>
                  {method.instructions && <li className="whitespace-pre-line">{method.instructions}</li>}
                </ol>
              </div>
              <div className="grid gap-4 sm:grid-cols-2">
                <PhoneInput label="Your number (sender)" value={form.sender_number} onValue={(v) => setForm({ ...form, sender_number: v })} error={errors.sender_number} required />
                <Input label="Transaction ID (TrxID)" placeholder="e.g. 9BX7K2LQ1A" value={form.transaction_id} onChange={(e) => setForm({ ...form, transaction_id: e.target.value.toUpperCase() })} error={errors.transaction_id} required />
              </div>
              <div>
                <span className="mb-1.5 block text-sm font-semibold">Payment screenshot <span className="font-normal text-muted">(optional)</span></span>
                <label className="flex min-h-20 cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-border bg-white p-3 text-sm text-muted hover:border-primary">
                  {preview ? <img src={preview} alt="Screenshot preview" className="max-h-56 rounded-lg" /> : <><ImageUp size={22} />Add a screenshot to help us verify faster (JPG, PNG or WebP, up to 5 MB)</>}
                  <input type="file" accept="image/jpeg,image/png,image/webp" className="sr-only" onChange={(e) => setFile(e.target.files?.[0] || null)} />
                </label>
                {errors.screenshot && <p className="mt-1 text-sm text-red-600">{errors.screenshot}</p>}
              </div>
              <p className="flex items-start gap-2 text-sm text-muted"><Clock size={16} className="mt-0.5 shrink-0" />Our team checks each payment by hand, usually within a few hours. {plan.kind === 'pack' ? 'The extra credits are added once it is approved.' : 'Your plan starts once it is approved.'}</p>
            </>
          )}
        </div>
      )}
    </Modal>
  );
}

export default function Plans() {
  useTitle('Plans');
  const { token } = useAuth();
  const navigate = useNavigate();
  const [chosen, setChosen] = useState<Plan | null>(null);
  const plans = useQuery({ queryKey: ['plans'], queryFn: () => api.get<Plan[]>('/plans').then((r) => r.data) });
  const sub = useQuery({ queryKey: ['subscription'], queryFn: () => api.get<{ paid: boolean }>('/subscription').then((r) => r.data), enabled: !!token });
  const [params] = useSearchParams();
  const needViews = params.get('need') === 'profile_view';
  const usedUp = needViews && params.get('reason') === 'used_up';
  const mainPlans = (plans.data || []).filter((p) => p.kind !== 'pack');
  const packs = (plans.data || []).filter((p) => p.kind === 'pack');
  const canBuyPack = !!sub.data?.paid;

  return (
    <Container className="py-8 sm:py-12">
      <PageTitle title="Membership plans" text="Browsing and creating your biodata are always free." />
      {usedUp ? (
        <div className="mx-auto mb-6 flex max-w-5xl items-start gap-3 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm">
          <Lock size={18} className="mt-0.5 shrink-0 text-amber-700" />
          <p><strong>You have used all the profile views in your plan.</strong> Profiles you already opened still open for free. To open new ones, add extra views below or choose a plan; buying a plan now keeps your remaining days and adds them on top.</p>
        </div>
      ) : needViews && (
        <div className="mx-auto mb-6 flex max-w-5xl items-start gap-3 rounded-xl border border-primary/30 bg-primary-soft p-4 text-sm">
          <Lock size={18} className="mt-0.5 shrink-0 text-primary" />
          <p><strong>Opening a full profile needs a plan.</strong> Each plan includes a number of profile views (for example, 20 on Basic). Opening the same profile again is free. Photos also show without blur on a paid plan.</p>
        </div>
      )}
      {plans.isError ? <ErrorState onRetry={() => plans.refetch()} /> : plans.isLoading ? <div className="grid gap-5 md:grid-cols-3"><Skeleton className="h-80" /><Skeleton className="h-80" /><Skeleton className="h-80" /></div>
        : <PlanGrid plans={mainPlans} onChoose={(p) => (token ? setChosen(p) : navigate('/login?redirect=/plans'))} />}
      {!!packs.length && token && <PackGrid packs={packs} canBuy={canBuyPack} onChoose={setChosen} />}
      <PaymentModal plan={chosen} onClose={() => setChosen(null)} />
    </Container>
  );
}
