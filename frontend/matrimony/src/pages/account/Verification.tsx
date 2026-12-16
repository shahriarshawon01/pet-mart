import { useState } from 'react';
import { BadgeCheck, Clock, ShieldCheck } from 'lucide-react';
import { toast } from 'sonner';
import { api, errorMessage, fieldErrors } from '@/lib/api';
import { useAuth } from '@/context/AuthContext';
import { useTitle } from '@/hooks/useTitle';
import { PageTitle } from '@/components/ui/Container';
import { Button } from '@/components/ui/Button';
import { Card, EmptyState } from '@/components/ui/Card';
import { Input } from '@/components/ui/Field';

function FilePick({ label, file, onChange, error, required }: { label: string; file: File | null; onChange: (f: File | null) => void; error?: string; required?: boolean }) {
  return (
    <div>
      <span className="mb-1.5 block text-sm font-semibold">{label}{required && <span className="text-primary"> *</span>}</span>
      <label className="flex min-h-14 cursor-pointer items-center gap-3 rounded-lg border border-dashed border-border bg-white px-3 text-sm hover:border-primary">
        <span className="truncate">{file ? file.name : 'Choose image'}</span>
        <input type="file" accept="image/jpeg,image/png,image/webp" className="sr-only" onChange={(e) => onChange(e.target.files?.[0] || null)} />
      </label>
      {error && <p className="mt-1 text-sm text-red-600">{error}</p>}
    </div>
  );
}

export default function Verification() {
  useTitle('NID verification');
  const { me, refresh } = useAuth();
  const [nid, setNid] = useState('');
  const [files, setFiles] = useState<Record<string, File | null>>({ nid_front: null, nid_back: null, selfie: null });
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [busy, setBusy] = useState(false);
  const p = me?.profile;

  if (!p) return <EmptyState title="Create your biodata first" action={<Button to="/account/profile">Create biodata</Button>} />;
  if (p.is_verified) return <EmptyState icon={<BadgeCheck size={24} />} title="You are verified" text="Your profile shows the verified badge." />;
  if (p.verification?.status === 'pending') return <EmptyState icon={<Clock size={24} />} title="Documents are being checked" text="We will let you know by SMS." />;

  const submit = async () => {
    const fd = new FormData();
    fd.append('nid_number', nid.trim());
    Object.entries(files).forEach(([k, f]) => f && fd.append(k, f));
    setBusy(true); setErrors({});
    try { const r = await api.post('/profile/verification', fd); toast.success(r.message || 'Submitted.'); await refresh(); }
    catch (err) { setErrors(fieldErrors(err)); toast.error(errorMessage(err)); }
    finally { setBusy(false); }
  };

  return (
    <div>
      <PageTitle title="NID verification" text="Verify your identity with your National ID card. Verified members get a badge and more replies." />
      {p.verification?.status === 'rejected' && <p className="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">Your last attempt was not accepted{p.verification.note ? `: ${p.verification.note}` : '.'} Please try again.</p>}
      <Card className="space-y-5 p-4 sm:p-6">
        <p className="flex gap-2 text-sm text-muted"><ShieldCheck size={18} className="shrink-0 text-primary" />Your NID images are stored privately. Only our verification team can open them, and every view is logged. They are never shown to other members.</p>
        <Input label="NID number" inputMode="numeric" value={nid} onChange={(e) => setNid(e.target.value.replace(/\D/g, ''))} maxLength={17} error={errors.nid_number} hint="10, 13 or 17 digits" required />
        <div className="grid gap-4 sm:grid-cols-3">
          <FilePick label="NID front" required file={files.nid_front} onChange={(f) => setFiles({ ...files, nid_front: f })} error={errors.nid_front} />
          <FilePick label="NID back" file={files.nid_back} onChange={(f) => setFiles({ ...files, nid_back: f })} error={errors.nid_back} />
          <FilePick label="Selfie holding the NID" required file={files.selfie} onChange={(f) => setFiles({ ...files, selfie: f })} error={errors.selfie} />
        </div>
        <div className="flex justify-end"><Button loading={busy} disabled={!nid || !files.nid_front || !files.selfie} onClick={submit}>Submit for verification</Button></div>
      </Card>
    </div>
  );
}
