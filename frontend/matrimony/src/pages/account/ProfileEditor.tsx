import { createContext, useContext, useEffect, useMemo, useRef, useState, type FormEvent, type ReactNode } from 'react';
import { Link } from 'react-router-dom';
import { useQueryClient } from '@tanstack/react-query';
import { AlertTriangle, CheckCircle2, Eye, ImagePlus, Plus, Star, Trash2 } from 'lucide-react';
import { toast } from 'sonner';
import { api, errorMessage, fieldErrors } from '@/lib/api';
import type { Address, Lookups, OwnProfile } from '@/lib/types';
import { heightOptions, label } from '@/lib/format';
import { useAuth } from '@/context/AuthContext';
import { useLookups } from '@/hooks/useLookups';
import { useTitle } from '@/hooks/useTitle';
import { PageTitle } from '@/components/ui/Container';
import { Button } from '@/components/ui/Button';
import { Badge, Card, Skeleton, statusTone } from '@/components/ui/Card';
import { Checkbox, ChipGroup, Input, Select, Textarea } from '@/components/ui/Field';
import { PhoneInput } from '@/components/ui/PhoneInput';
import { phoneError, toLocalPhone } from '@/lib/phone';

const opts = (list: { id: number; name: string }[] = []) => list.map((x) => ({ value: x.id, label: x.name }));
const strOpts = (list: string[]) => list.map((x) => ({ value: x, label: label(x) }));
const num = (v: string) => (v === '' ? null : Number(v));
const val = (v: unknown) => (v === null || v === undefined ? '' : String(v));

type Saver = (section: string, body: object) => Promise<boolean>;

/** Set by the editor page: opens the next tab after a successful save (null on the last tab). */
const NextTab = createContext<(() => void) | null>(null);

function useSaver(): [Saver, Record<string, string>, boolean] {
  const qc = useQueryClient();
  const next = useContext(NextTab);
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [busy, setBusy] = useState(false);
  const save: Saver = async (section, body) => {
    setBusy(true); setErrors({});
    try {
      const res = section === 'create' ? await api.post('/profile', body) : await api.put(`/profile/${section}`, body);
      toast.success(res.message || 'Saved.');
      await qc.invalidateQueries({ queryKey: ['me'] });
      if (section !== 'create') next?.();
      return true;
    } catch (err) {
      const fe = fieldErrors(err);
      setErrors(fe);
      toast.error(errorMessage(err));
      return false;
    } finally { setBusy(false); }
  };
  return [save, errors, busy];
}

function FormCard({ title, text, onSubmit, busy, children, disabled }: { title: string; text?: string; onSubmit: () => void; busy: boolean; children: ReactNode; disabled?: boolean }) {
  const submit = (e: FormEvent) => { e.preventDefault(); onSubmit(); };
  const next = useContext(NextTab);
  return (
    <Card className="p-4 sm:p-6">
      <form onSubmit={submit} noValidate>
        <h2 className="text-lg font-bold">{title}</h2>
        {text && <p className="mt-1 text-sm text-muted">{text}</p>}
        <fieldset disabled={disabled} className="mt-5 space-y-4">{children}</fieldset>
        <div className="mt-6 flex justify-end"><Button type="submit" loading={busy} disabled={disabled}>{next ? 'Save & next' : 'Save'}</Button></div>
      </form>
    </Card>
  );
}

// ── Basic ────────────────────────────────────────────────────
function BasicForm({ lk, profile, disabled }: { lk: Lookups; profile: OwnProfile | null; disabled?: boolean }) {
  const [save, errors, busy] = useSaver();
  const b = profile?.basic;
  const [f, setF] = useState(() => ({
    display_name: val(b?.display_name), created_for: val(b?.created_for || 'self'), gender: val(b?.gender), birth_date: val(b?.birth_date),
    height_cm: val(b?.height_cm), weight_kg: val(b?.weight_kg), blood_group: val(b?.blood_group), religion_id: val(b?.religion_id), caste_id: val(b?.caste_id),
    marital_status: val(b?.marital_status || 'never_married'), children_count: val(b?.children_count), occupation_id: val(b?.occupation_id), occupation_detail: val(b?.occupation_detail),
    income_range_id: val(b?.income_range_id), family_type: val(b?.family_type), family_economic_status: val(b?.family_economic_status), about: val(b?.about),
  }));
  const set = (k: keyof typeof f) => (e: { target: { value: string } }) => setF({ ...f, [k]: e.target.value });
  const creating = !profile;
  const live = profile?.status === 'active';

  const submit = () => {
    const body: Record<string, unknown> = {
      ...f, height_cm: num(f.height_cm), weight_kg: num(f.weight_kg), religion_id: num(f.religion_id), caste_id: num(f.caste_id), children_count: num(f.children_count),
      occupation_id: num(f.occupation_id), income_range_id: num(f.income_range_id), blood_group: f.blood_group || null, family_type: f.family_type || null,
      family_economic_status: f.family_economic_status || null, occupation_detail: f.occupation_detail || null, about: f.about || null,
    };
    if (!creating && f.gender === b?.gender) delete body.gender; // send gender only when it changes
    save(creating ? 'create' : 'basic', body);
  };

  return (
    <FormCard title={creating ? 'Start your biodata' : 'Basic details'} text={creating ? 'Check gender and date of birth carefully: they decide who sees your biodata.' : live ? 'Changes on a live biodata are checked by our team before they show.' : undefined} onSubmit={submit} busy={busy} disabled={disabled}>
      <div className="grid gap-4 sm:grid-cols-2">
        <Input label="Name on biodata" required value={f.display_name} onChange={set('display_name')} error={errors.display_name} />
        <Select label="Profile created for" required value={f.created_for} onChange={set('created_for')} options={strOpts(lk.created_for)} error={errors.created_for} />
        <Select label="Gender" required value={f.gender} onChange={set('gender')} options={[{ value: 'female', label: 'Female (bride)' }, { value: 'male', label: 'Male (groom)' }]} error={errors.gender}
          hint={!creating && f.gender !== b?.gender ? 'Changing gender withdraws your pending interests and contact requests.' : undefined} />
        <Input label="Date of birth" type="date" required value={f.birth_date} onChange={set('birth_date')} error={errors.birth_date} hint="Minimum age: 18 for women, 21 for men." />
        <Select label="Religion" required value={f.religion_id} onChange={set('religion_id')} options={opts(lk.religions)} error={errors.religion_id} />
        <Select label="Caste / sect" value={f.caste_id} onChange={set('caste_id')} options={opts(lk.castes)} error={errors.caste_id} />
        <Select label="Marital status" required value={f.marital_status} onChange={set('marital_status')} options={strOpts(lk.marital_statuses)} error={errors.marital_status} />
        {f.marital_status !== 'never_married' && <Input label="Number of children" type="number" min={0} max={10} value={f.children_count} onChange={set('children_count')} error={errors.children_count} />}
        <Select label="Height" value={f.height_cm} onChange={set('height_cm')} options={heightOptions} error={errors.height_cm} />
        <Input label="Weight (kg)" type="number" min={30} max={200} value={f.weight_kg} onChange={set('weight_kg')} error={errors.weight_kg} />
        <Select label="Blood group" value={f.blood_group} onChange={set('blood_group')} options={lk.blood_groups.map((g) => ({ value: g, label: g }))} />
        <Select label="Occupation" value={f.occupation_id} onChange={set('occupation_id')} options={opts(lk.occupations)} error={errors.occupation_id} />
        <Input label="Job title / workplace" value={f.occupation_detail} onChange={set('occupation_detail')} maxLength={150} error={errors.occupation_detail} />
        <Select label="Monthly income" value={f.income_range_id} onChange={set('income_range_id')} options={opts(lk.income_ranges)} />
        <Select label="Family type" value={f.family_type} onChange={set('family_type')} options={strOpts(['nuclear', 'joint'])} />
        <Select label="Family economic status" value={f.family_economic_status} onChange={set('family_economic_status')} options={strOpts(['lower', 'lower_middle', 'middle', 'upper_middle', 'upper'])} />
      </div>
      <Textarea label="About" maxLength={2000} value={f.about} onChange={set('about')} error={errors.about} hint="A few lines about yourself, your values and your family. Do not write phone numbers here." />
    </FormCard>
  );
}

// ── Addresses ────────────────────────────────────────────────
function AddressFields({ lk, value, onChange, errors, prefix }: { lk: Lookups; value: Address; onChange: (a: Address) => void; errors: Record<string, string>; prefix: string }) {
  const bd = lk.countries.find((c) => c.iso2 === 'BD')?.id;
  const loc = lk.locations;
  const chain = useMemo(() => {
    const byId = new Map([...loc.divisions, ...loc.districts, ...loc.areas].map((l) => [l.id, l]));
    const out: number[] = [];
    let cur = value.location_id ? byId.get(value.location_id) : undefined;
    while (cur) { out.unshift(cur.id); cur = cur.parent_id ? byId.get(cur.parent_id) : undefined; }
    return out;
  }, [loc, value.location_id]);
  const [div, dist, area] = chain;
  const pick = (id: string, fallback?: number) => onChange({ ...value, location_id: id ? Number(id) : fallback ?? null });

  return (
    <div className="grid gap-4 sm:grid-cols-2">
      <Select label="Country" required value={val(value.country_id)} onChange={(e) => onChange({ ...value, country_id: num(e.target.value), location_id: null })} options={opts(lk.countries)} error={errors[`${prefix}.country_id`]} />
      {value.country_id === bd ? (
        <>
          <Select label="Division" value={val(div)} onChange={(e) => pick(e.target.value)} options={opts(loc.divisions)} />
          <Select label="District" value={val(dist)} disabled={!div} onChange={(e) => pick(e.target.value, div)} options={opts(loc.districts.filter((d) => d.parent_id === div))} />
          <Select label="Area / upazila" value={val(area)} disabled={!dist} onChange={(e) => pick(e.target.value, dist)} options={opts(loc.areas.filter((a) => a.parent_id === dist))} />
        </>
      ) : value.country_id ? (
        <Select label="Residency status" value={val(value.residency_status)} onChange={(e) => onChange({ ...value, residency_status: e.target.value || null })} options={strOpts(['citizen', 'permanent_resident', 'work_permit', 'student_visa', 'other'])} />
      ) : null}
      <Input className="sm:col-span-2" label="Address line (private, never shown)" maxLength={255} value={val(value.address_line)} onChange={(e) => onChange({ ...value, address_line: e.target.value || null })} />
    </div>
  );
}

function AddressForm({ lk, profile, disabled }: { lk: Lookups; profile: OwnProfile; disabled?: boolean }) {
  const [save, errors, busy] = useSaver();
  const bd = lk.countries.find((c) => c.iso2 === 'BD')?.id ?? null;
  const empty: Address = { country_id: bd, location_id: null, address_line: null, residency_status: null };
  const [present, setPresent] = useState<Address>(profile.addresses.present || empty);
  const [permanent, setPermanent] = useState<Address>(profile.addresses.permanent || empty);
  const [same, setSame] = useState(!profile.addresses.permanent);
  return (
    <FormCard title="Address" text="Only the area and country are shown to others." busy={busy} disabled={disabled} onSubmit={() => save('addresses', { present, permanent: same ? present : permanent })}>
      <h3 className="font-semibold">Present address</h3>
      <AddressFields lk={lk} value={present} onChange={setPresent} errors={errors} prefix="present" />
      <Checkbox label="Permanent address is the same" checked={same} onChange={(e) => setSame(e.target.checked)} />
      {!same && <><h3 className="font-semibold">Permanent address</h3><AddressFields lk={lk} value={permanent} onChange={setPermanent} errors={errors} prefix="permanent" /></>}
    </FormCard>
  );
}

// ── Education & family (repeatable rows) ─────────────────────
function EducationForm({ lk, profile, disabled }: { lk: Lookups; profile: OwnProfile; disabled?: boolean }) {
  const [save, errors, busy] = useSaver();
  const blank = { education_level_id: 0, subject: null, institution: null, passing_year: null, result: null };
  const [items, setItems] = useState(profile.educations.length ? profile.educations : [blank]);
  const upd = (i: number, patch: object) => setItems(items.map((x, j) => (j === i ? { ...x, ...patch } : x)));
  return (
    <FormCard title="Education" busy={busy} disabled={disabled} onSubmit={() => save('educations', { items: items.filter((x) => x.education_level_id) })}>
      {items.map((e, i) => (
        <div key={i} className="grid gap-3 rounded-xl border border-border p-4 sm:grid-cols-2">
          <Select label="Degree / level" required value={val(e.education_level_id || '')} onChange={(ev) => upd(i, { education_level_id: Number(ev.target.value) })} options={opts(lk.education_levels)} error={errors[`items.${i}.education_level_id`]} />
          <Input label="Subject" value={val(e.subject)} onChange={(ev) => upd(i, { subject: ev.target.value || null })} />
          <Input label="Institution" value={val(e.institution)} onChange={(ev) => upd(i, { institution: ev.target.value || null })} />
          <div className="grid grid-cols-2 gap-3">
            <Input label="Passing year" type="number" value={val(e.passing_year)} onChange={(ev) => upd(i, { passing_year: num(ev.target.value) })} error={errors[`items.${i}.passing_year`]} />
            <Input label="Result" value={val(e.result)} onChange={(ev) => upd(i, { result: ev.target.value || null })} />
          </div>
          <button type="button" onClick={() => setItems(items.filter((_, j) => j !== i))} className="flex items-center gap-1 text-sm font-semibold text-red-600 sm:col-span-2"><Trash2 size={15} /> Remove</button>
        </div>
      ))}
      {items.length < 6 && <Button variant="outline" icon={<Plus size={16} />} onClick={() => setItems([...items, blank])}>Add education</Button>}
    </FormCard>
  );
}

function FamilyForm({ lk, profile, disabled }: { lk: Lookups; profile: OwnProfile; disabled?: boolean }) {
  const [save, errors, busy] = useSaver();
  const blank = { relation: 'father', occupation_id: null, occupation_detail: null, is_alive: true, marital_status: null, note: null };
  const [items, setItems] = useState(profile.family.length ? profile.family : [blank, { ...blank, relation: 'mother' }]);
  const upd = (i: number, patch: object) => setItems(items.map((x, j) => (j === i ? { ...x, ...patch } : x)));
  return (
    <FormCard title="Family members" busy={busy} disabled={disabled} onSubmit={() => save('family', { items })}>
      {items.map((m, i) => (
        <div key={i} className="grid gap-3 rounded-xl border border-border p-4 sm:grid-cols-2">
          <Select label="Relation" required value={m.relation} onChange={(e) => upd(i, { relation: e.target.value })} options={strOpts(['father', 'mother', 'brother', 'sister', 'other'])} error={errors[`items.${i}.relation`]} />
          <Select label="Occupation" value={val(m.occupation_id)} onChange={(e) => upd(i, { occupation_id: num(e.target.value) })} options={opts(lk.occupations)} />
          <Input label="Details" value={val(m.occupation_detail)} onChange={(e) => upd(i, { occupation_detail: e.target.value || null })} />
          {['brother', 'sister'].includes(m.relation) && <Select label="Marital status" value={val(m.marital_status)} onChange={(e) => upd(i, { marital_status: e.target.value || null })} options={strOpts(['never_married', 'married', 'divorced', 'widowed'])} />}
          <Checkbox label="Alive" checked={m.is_alive !== false} onChange={(e) => upd(i, { is_alive: e.target.checked })} />
          <button type="button" onClick={() => setItems(items.filter((_, j) => j !== i))} className="flex items-center gap-1 text-sm font-semibold text-red-600"><Trash2 size={15} /> Remove</button>
        </div>
      ))}
      {items.length < 15 && <Button variant="outline" icon={<Plus size={16} />} onClick={() => setItems([...items, { ...blank, relation: 'brother' }])}>Add family member</Button>}
    </FormCard>
  );
}

// ── Questions (lifestyle etc.) ───────────────────────────────
function AnswersForm({ lk, profile, disabled }: { lk: Lookups; profile: OwnProfile; disabled?: boolean }) {
  const [save, errors, busy] = useSaver();
  const [answers, setAnswers] = useState<Record<string, string | string[] | null>>(profile.answers || {});
  return (
    <FormCard title="Lifestyle and more" busy={busy} disabled={disabled} onSubmit={() => save('answers', { answers })}>
      <div className="grid gap-4 sm:grid-cols-2">
        {lk.questions.map((q) => {
          const v = answers[q.key];
          const set = (x: string | string[] | null) => setAnswers({ ...answers, [q.key]: x });
          const err = errors[`answers.${q.key}`];
          if (q.type === 'select') return <Select key={q.key} label={q.label} required={q.is_required} value={val(v)} onChange={(e) => set(e.target.value || null)} options={(q.options || []).map((o) => ({ value: o, label: o }))} error={err} />;
          if (q.type === 'multiselect') return <div key={q.key} className="sm:col-span-2"><ChipGroup label={q.label} options={(q.options || []).map((o) => ({ value: o, label: o }))} value={Array.isArray(v) ? v : []} onChange={set} /></div>;
          if (q.type === 'textarea') return <Textarea key={q.key} className="sm:col-span-2" label={q.label} required={q.is_required} value={val(v)} onChange={(e) => set(e.target.value || null)} error={err} />;
          return <Input key={q.key} label={q.label} required={q.is_required} value={val(v)} onChange={(e) => set(e.target.value || null)} error={err} />;
        })}
      </div>
    </FormCard>
  );
}

// ── Partner preference ───────────────────────────────────────
function PreferenceForm({ lk, profile }: { lk: Lookups; profile: OwnProfile }) {
  const [save, errors, busy] = useSaver();
  const p = profile.preference;
  const [f, setF] = useState({ age_min: val(p.age_min), age_max: val(p.age_max), height_min_cm: val(p.height_min_cm), height_max_cm: val(p.height_max_cm), note: val(p.note) });
  const [religion_ids, setRel] = useState<number[]>(p.religion_ids || []);
  const [marital_statuses, setMs] = useState<string[]>(p.marital_statuses || []);
  const [education_level_ids, setEdu] = useState<number[]>(p.education_level_ids || []);
  const [location_ids, setLoc] = useState<number[]>(p.location_ids || []);
  const ages = Array.from({ length: 63 }, (_, i) => ({ value: 18 + i, label: `${18 + i}` }));
  return (
    <FormCard title="Partner preference" text="Used to suggest matches. Not shown as a filter to others." busy={busy}
      onSubmit={() => save('preference', { age_min: num(f.age_min), age_max: num(f.age_max), height_min_cm: num(f.height_min_cm), height_max_cm: num(f.height_max_cm), note: f.note || null, religion_ids, marital_statuses, education_level_ids, location_ids })}>
      <div className="grid gap-4 sm:grid-cols-2">
        <div className="grid grid-cols-2 gap-3"><Select label="Age from" value={f.age_min} onChange={(e) => setF({ ...f, age_min: e.target.value })} options={ages} placeholder="Any" /><Select label="to" value={f.age_max} onChange={(e) => setF({ ...f, age_max: e.target.value })} options={ages} placeholder="Any" error={errors.age_max} /></div>
        <div className="grid grid-cols-2 gap-3"><Select label="Height from" value={f.height_min_cm} onChange={(e) => setF({ ...f, height_min_cm: e.target.value })} options={heightOptions} placeholder="Any" /><Select label="to" value={f.height_max_cm} onChange={(e) => setF({ ...f, height_max_cm: e.target.value })} options={heightOptions} placeholder="Any" error={errors.height_max_cm} /></div>
      </div>
      <ChipGroup label="Religion" options={opts(lk.religions)} value={religion_ids} onChange={setRel} />
      <ChipGroup label="Marital status" options={strOpts(lk.marital_statuses)} value={marital_statuses} onChange={setMs} />
      <ChipGroup label="Education" options={opts(lk.education_levels)} value={education_level_ids} onChange={setEdu} />
      <ChipGroup label="Division" options={opts(lk.locations.divisions)} value={location_ids} onChange={setLoc} />
      <Textarea label="Anything else" maxLength={1000} value={f.note} onChange={(e) => setF({ ...f, note: e.target.value })} />
    </FormCard>
  );
}

// ── Contact (private) ────────────────────────────────────────
function ContactForm({ profile }: { profile: OwnProfile }) {
  const [save, serverErrors, busy] = useSaver();
  const c = profile.contact;
  const [f, setF] = useState({ phone: toLocalPhone(c?.phone), email: val(c?.email), guardian_name: val(c?.guardian_name), guardian_relation: val(c?.guardian_relation), guardian_phone: toLocalPhone(c?.guardian_phone), show_guardian_instead: !!c?.show_guardian_instead });
  const [local, setLocal] = useState<Record<string, string>>({});
  const errors = { ...serverErrors, ...local };
  const set = (k: keyof typeof f) => (e: { target: { value: string } }) => setF({ ...f, [k]: e.target.value });
  const setPhone = (k: 'phone' | 'guardian_phone') => (v: string) => { setF({ ...f, [k]: v }); setLocal(({ [k]: _, ...rest }) => rest); };
  const submit = () => {
    const found: Record<string, string> = {};
    const phone = phoneError(f.phone);
    const guardian = phoneError(f.guardian_phone, f.show_guardian_instead);
    if (phone) found.phone = phone;
    if (guardian) found.guardian_phone = f.guardian_phone ? guardian : "Guardian's mobile number is required when you share it instead of yours.";
    setLocal(found);
    if (Object.keys(found).length) { toast.error(Object.values(found)[0]); return; }
    save('contact', { ...f, email: f.email || null, guardian_name: f.guardian_name || null, guardian_relation: f.guardian_relation || null, guardian_phone: f.guardian_phone || null });
  };
  return (
    <FormCard title="Contact details" text="Private. Shared only with members whose contact request you approve." busy={busy} onSubmit={submit}>
      <div className="grid gap-4 sm:grid-cols-2">
        <PhoneInput label="Phone" required value={f.phone} onValue={setPhone('phone')} error={errors.phone} hint="11 digits, e.g. 01712345678" />
        <Input label="Email" type="email" value={f.email} onChange={set('email')} error={errors.email} />
        <Input label="Guardian name" value={f.guardian_name} onChange={set('guardian_name')} />
        <Input label="Guardian relation" value={f.guardian_relation} onChange={set('guardian_relation')} placeholder="e.g. Father" />
        <PhoneInput label="Guardian phone" required={f.show_guardian_instead} value={f.guardian_phone} onValue={setPhone('guardian_phone')} error={errors.guardian_phone} />
      </div>
      <Checkbox label="Share my guardian's contact instead of mine" checked={f.show_guardian_instead} onChange={(e) => setF({ ...f, show_guardian_instead: e.target.checked })} />
    </FormCard>
  );
}

// ── Photos ───────────────────────────────────────────────────
function PhotosForm({ profile, max }: { profile: OwnProfile; max: number }) {
  const qc = useQueryClient();
  const [busy, setBusy] = useState(false);
  const run = async (fn: () => Promise<{ message?: string }>) => {
    setBusy(true);
    try { const r = await fn(); toast.success(r.message || 'Done.'); await qc.invalidateQueries({ queryKey: ['me'] }); }
    catch (err) { toast.error(errorMessage(err)); }
    finally { setBusy(false); }
  };
  const upload = (file?: File) => { if (!file) return; const fd = new FormData(); fd.append('photo', file); run(() => api.post('/profile/photos', fd)); };

  return (
    <Card className="p-4 sm:p-6">
      <h2 className="text-lg font-bold">Photos</h2>
      <p className="mt-1 text-sm text-muted">Up to {max} photos. Each photo is checked before others can see it. Who can see them is set in <Link to="/account/settings" className="font-semibold text-primary">settings</Link>.</p>
      <div className="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
        {profile.photos.map((ph) => (
          <div key={ph.id} className="overflow-hidden rounded-xl border border-border bg-white">
            <div className="relative aspect-[4/5] bg-zinc-100">
              {ph.url && <img src={ph.url} alt="" className="h-full w-full object-cover" />}
              <div className="absolute left-2 top-2 flex gap-1"><Badge tone={statusTone(ph.status)}>{label(ph.status)}</Badge>{ph.is_primary && <Badge tone="dark"><Star size={11} /> Main</Badge>}</div>
            </div>
            {ph.rejection_reason && <p className="px-3 pt-2 text-xs text-red-600">{ph.rejection_reason}</p>}
            <div className="flex justify-between p-2">
              {!ph.is_primary ? <button disabled={busy} onClick={() => run(() => api.post(`/profile/photos/${ph.id}/primary`))} className="min-h-9 px-2 text-sm font-semibold text-ink">Make main</button> : <span />}
              <button disabled={busy} onClick={() => window.confirm('Delete this photo?') && run(() => api.del(`/profile/photos/${ph.id}`))} className="grid h-9 w-9 place-items-center rounded-lg text-red-600 hover:bg-red-50" aria-label="Delete photo"><Trash2 size={16} /></button>
            </div>
          </div>
        ))}
        {profile.photos.length < max && (
          <label className={`flex aspect-[4/5] cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-border text-sm font-semibold text-muted hover:border-primary hover:text-primary ${busy ? 'pointer-events-none opacity-60' : ''}`}>
            <ImagePlus size={28} /> Add photo
            <input type="file" accept="image/jpeg,image/png,image/webp" className="sr-only" onChange={(e) => { upload(e.target.files?.[0]); e.target.value = ''; }} />
          </label>
        )}
      </div>
    </Card>
  );
}

// ── Page ─────────────────────────────────────────────────────
const TABS = [
  { key: 'basic', label: 'Basic' }, { key: 'addresses', label: 'Address' }, { key: 'educations', label: 'Education' }, { key: 'family', label: 'Family' },
  { key: 'answers', label: 'Lifestyle' }, { key: 'preference', label: 'Partner' }, { key: 'contact', label: 'Contact' }, { key: 'photos', label: 'Photos' },
] as const;

export default function ProfileEditor() {
  useTitle('My biodata');
  const { me, loading } = useAuth();
  const { data: lk } = useLookups();
  const qc = useQueryClient();
  const [tab, setTab] = useState<(typeof TABS)[number]['key']>('basic');
  const [submitting, setSubmitting] = useState(false);
  const tabsRef = useRef<HTMLDivElement>(null);
  const profile = me?.profile ?? null;
  useEffect(() => { if (me?.missing?.length && tab === 'basic' && profile) setTab((me.missing[0].split('.')[0] as typeof tab) || 'basic'); /* jump to the first gap once */ }, [profile?.id]); // eslint-disable-line react-hooks/exhaustive-deps

  if (loading || !lk || !me) return <div className="space-y-4"><Skeleton className="h-10 w-1/3" /><Skeleton className="h-96" /></div>;
  if (!profile) return <><PageTitle title="Create your biodata" text="Step 1 of 2: basic details. You can fill in the rest after this." /><BasicForm lk={lk} profile={null} /></>;

  const locked = profile.status === 'pending' || profile.status === 'suspended';
  const canSubmit = profile.status === 'draft' || profile.status === 'rejected';
  const missing = me.missing || [];
  const submit = async () => {
    setSubmitting(true);
    try { const r = await api.post('/profile/submit'); toast.success(r.message || 'Submitted.'); await qc.invalidateQueries({ queryKey: ['me'] }); }
    catch (err) { toast.error(errorMessage(err)); }
    finally { setSubmitting(false); }
  };
  const index = TABS.findIndex((t) => t.key === tab);
  const goNext = index < TABS.length - 1 ? () => { setTab(TABS[index + 1].key); tabsRef.current?.scrollIntoView({ behavior: 'smooth', block: 'start' }); } : null;
  const forms: Record<string, ReactNode> = {
    basic: <BasicForm key={`b${profile.id}`} lk={lk} profile={profile} disabled={locked} />,
    addresses: <AddressForm lk={lk} profile={profile} disabled={locked} />,
    educations: <EducationForm lk={lk} profile={profile} disabled={locked} />,
    family: <FamilyForm lk={lk} profile={profile} disabled={locked} />,
    answers: <AnswersForm lk={lk} profile={profile} disabled={locked} />,
    preference: <PreferenceForm lk={lk} profile={profile} />,
    contact: <ContactForm profile={profile} />,
    photos: <PhotosForm profile={profile} max={lk.max_photos} />,
  };

  return (
    <div className="space-y-5">
      <PageTitle title="My biodata" text={`ID ${profile.code}`} action={<Button variant="outline" icon={<Eye size={16} />} to={`/profile/${profile.code}`}>View as others</Button>} />

      <Card className="p-4 sm:p-5">
        <div className="flex flex-wrap items-center gap-3">
          <Badge tone={statusTone(profile.status)}>{label(profile.status)}</Badge>
          <div className="flex min-w-40 flex-1 items-center gap-3"><div className="h-2 flex-1 overflow-hidden rounded-full bg-zinc-100"><div className="h-full bg-primary" style={{ width: `${profile.completeness_percent}%` }} /></div><span className="text-sm font-semibold">{profile.completeness_percent}%</span></div>
          {canSubmit && <Button loading={submitting} disabled={missing.length > 0} onClick={submit} icon={<CheckCircle2 size={18} />}>Submit for review</Button>}
        </div>
        {profile.status === 'rejected' && profile.rejection_reason && <p className="mt-3 flex gap-2 text-sm text-red-700"><AlertTriangle size={16} className="mt-0.5 shrink-0" />Not approved: {profile.rejection_reason}. Please fix it and submit again.</p>}
        {profile.status === 'pending' && <p className="mt-3 text-sm text-muted">Your biodata is being reviewed. You can edit it again after the review.</p>}
        {profile.pending_revision && <p className="mt-3 text-sm text-amber-700">Your recent changes ({profile.pending_revision.sections.map(label).join(', ')}) will appear after a quick review.</p>}
        {canSubmit && missing.length > 0 && <p className="mt-3 text-sm text-muted">Still needed before you can submit: <strong className="text-ink">{missing.map((m) => label(m.replace('answers.', ''))).join(', ')}</strong></p>}
      </Card>

      <div ref={tabsRef} className="-mx-4 flex scroll-mt-20 gap-1 overflow-x-auto px-4 sm:mx-0 sm:px-0" role="tablist">
        {TABS.map((t) => {
          const gap = missing.some((m) => m.split('.')[0] === t.key);
          return (
            <button key={t.key} role="tab" aria-selected={tab === t.key} onClick={() => setTab(t.key)}
              className={`relative min-h-11 shrink-0 rounded-lg px-4 text-sm font-semibold ${tab === t.key ? 'bg-ink text-white' : 'bg-white text-ink ring-1 ring-border hover:bg-zinc-50'}`}>
              {t.label}{gap && <span className="absolute right-1.5 top-1.5 h-2 w-2 rounded-full bg-primary" aria-label="needs attention" />}
            </button>
          );
        })}
      </div>
      <NextTab.Provider value={goNext}>{forms[tab]}</NextTab.Provider>
    </div>
  );
}
