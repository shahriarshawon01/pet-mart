import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Check, Clock, Copy, ImageUp } from 'lucide-react';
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
  const method = methods.data?.find((m) => m.id === methodId) || methods.data?.[0];

  useEffect(() => { if (!file) { setPreview(null); return; } const url = URL.createObjectURL(file); setPreview(url); return () => URL.revokeObjectURL(url); }, [file]);

  const submit = async () => {
    if (!plan || !method || !file) return;
    const fd = new FormData();
    fd.append('plan_id', String(plan.id));
    fd.append('payment_method_id', String(method.id));
    fd.append('sender_number', form.sender_number.trim());
    fd.append('transaction_id', form.transaction_id.trim());
    fd.append('screenshot', file);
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
      footer={method && <Button loading={busy} disabled={!file || !form.sender_number || !form.transaction_id} onClick={submit}>Submit payment</Button>}>
      {methods.isLoading ? <Skeleton className="h-40" /> : !methods.data?.length ? (
        <EmptyState title="Online payment is not open yet" text="Please contact support to upgrade your plan." />
      ) : plan && method && (
        <div className="space-y-5">
          <div className="flex gap-2 overflow-x-auto" role="tablist">
            {methods.data.map((m) => <button key={m.id} role="tab" aria-selected={m.id === method.id} onClick={() => setMethodId(m.id)} className={`min-h-11 shrink-0 rounded-lg border px-4 font-semibold ${m.id === method.id ? 'border-primary bg-primary-soft text-primary' : 'border-border'}`}>{m.display_name}</button>)}
          </div>
          <ol className="list-decimal space-y-2 rounded-xl bg-zinc-50 p-4 pl-8 text-sm">
            <li>Open {method.display_name} and use <strong>{method.account_type === 'merchant' ? 'Payment' : 'Send Money'}</strong>.</li>
            <li className="break-all">Send <strong>{money(plan.price, plan.currency)}</strong> to <strong className="font-mono">{method.account_number}</strong> <button onClick={() => copy(method.account_number)} className="ml-1 inline-flex items-center gap-1 rounded bg-white px-2 py-0.5 text-xs font-semibold ring-1 ring-border"><Copy size={12} /> Copy</button></li>
            <li>Note the Transaction ID (TrxID) and take a screenshot of the confirmation.</li>
            {method.instructions && <li className="whitespace-pre-line">{method.instructions}</li>}
          </ol>
          <div className="grid gap-4 sm:grid-cols-2">
            <Input label="Your number (sender)" inputMode="tel" placeholder="01XXXXXXXXX" value={form.sender_number} onChange={(e) => setForm({ ...form, sender_number: e.target.value })} error={errors.sender_number} required />
            <Input label="Transaction ID (TrxID)" placeholder="e.g. 9BX7K2LQ1A" value={form.transaction_id} onChange={(e) => setForm({ ...form, transaction_id: e.target.value.toUpperCase() })} error={errors.transaction_id} required />
          </div>
          <div>
            <span className="mb-1.5 block text-sm font-semibold">Payment screenshot <span className="text-primary">*</span></span>
            <label className="flex min-h-28 cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-border bg-white p-4 text-sm text-muted hover:border-primary">
              {preview ? <img src={preview} alt="Screenshot preview" className="max-h-56 rounded-lg" /> : <><ImageUp size={26} />Tap to choose an image (JPG, PNG or WebP, up to 5 MB)</>}
              <input type="file" accept="image/jpeg,image/png,image/webp" className="sr-only" onChange={(e) => setFile(e.target.files?.[0] || null)} />
            </label>
            {errors.screenshot && <p className="mt-1 text-sm text-red-600">{errors.screenshot}</p>}
          </div>
          <p className="flex items-start gap-2 text-sm text-muted"><Clock size={16} className="mt-0.5 shrink-0" />Our team checks each payment by hand, usually within a few hours. Your plan starts once it is approved.</p>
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

  return (
    <Container className="py-8 sm:py-12">
      <PageTitle title="Membership plans" text="Browsing and creating your biodata are always free." />
      {plans.isError ? <ErrorState onRetry={() => plans.refetch()} /> : plans.isLoading ? <div className="grid gap-5 md:grid-cols-3"><Skeleton className="h-80" /><Skeleton className="h-80" /><Skeleton className="h-80" /></div>
        : <PlanGrid plans={plans.data || []} onChoose={(p) => (token ? setChosen(p) : navigate('/login?redirect=/plans'))} />}
      <PaymentModal plan={chosen} onClose={() => setChosen(null)} />
    </Container>
  );
}
