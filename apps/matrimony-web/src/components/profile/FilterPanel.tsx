import { useMemo } from 'react';
import { useLookups } from '@/hooks/useLookups';
import { ChipGroup, Checkbox, Select } from '@/components/ui/Field';
import { heightOptions, label } from '@/lib/format';

export interface Filters {
  gender?: string; age_min?: string; age_max?: string; height_min_cm?: string; height_max_cm?: string;
  religion_ids?: number[]; marital_statuses?: string[]; education_level_ids?: number[]; occupation_ids?: number[];
  location_ids?: number[]; verified?: boolean; with_photo?: boolean; sort?: string;
}

const ages = Array.from({ length: 63 }, (_, i) => ({ value: 18 + i, label: `${18 + i}` }));

export function FilterPanel({ value, onChange, showGender }: { value: Filters; onChange: (f: Filters) => void; showGender: boolean }) {
  const { data: lk } = useLookups();
  const set = (patch: Partial<Filters>) => onChange({ ...value, ...patch });
  const divisions = useMemo(() => (lk?.locations.divisions || []).map((d) => ({ value: d.id, label: d.name })), [lk]);
  const districts = useMemo(() => {
    const div = new Set(value.location_ids || []);
    return (lk?.locations.districts || []).filter((d) => d.parent_id && div.has(d.parent_id)).map((d) => ({ value: d.id, label: d.name }));
  }, [lk, value.location_ids]);
  const divIds = new Set(divisions.map((d) => d.value));
  const selectedDivs = (value.location_ids || []).filter((id) => divIds.has(id));
  const selectedDists = (value.location_ids || []).filter((id) => !divIds.has(id));
  const parentOf = (id: number) => lk?.locations.districts.find((d) => d.id === id)?.parent_id ?? -1;
  if (!lk) return <p className="text-sm text-muted">Loading filters…</p>;

  return (
    <div className="space-y-5">
      {showGender && (
        <ChipGroup label="Looking for" options={[{ value: 'female', label: 'Bride' }, { value: 'male', label: 'Groom' }]}
          value={value.gender ? [value.gender] : []} onChange={(v) => set({ gender: v[v.length - 1] })} />
      )}
      <div className="grid grid-cols-2 gap-3">
        <Select label="Age from" value={value.age_min || ''} onChange={(e) => set({ age_min: e.target.value })} options={ages} placeholder="Any" />
        <Select label="to" value={value.age_max || ''} onChange={(e) => set({ age_max: e.target.value })} options={ages} placeholder="Any" />
      </div>
      <div className="grid grid-cols-2 gap-3">
        <Select label="Height from" value={value.height_min_cm || ''} onChange={(e) => set({ height_min_cm: e.target.value })} options={heightOptions} placeholder="Any" />
        <Select label="to" value={value.height_max_cm || ''} onChange={(e) => set({ height_max_cm: e.target.value })} options={heightOptions} placeholder="Any" />
      </div>
      <ChipGroup label="Religion" options={lk.religions.map((r) => ({ value: r.id, label: r.name }))} value={value.religion_ids || []} onChange={(v) => set({ religion_ids: v })} />
      <ChipGroup label="Marital status" options={lk.marital_statuses.map((m) => ({ value: m, label: label(m) }))} value={value.marital_statuses || []} onChange={(v) => set({ marital_statuses: v })} />
      <ChipGroup label="Division" options={divisions} value={selectedDivs}
        onChange={(v) => set({ location_ids: [...v, ...selectedDists.filter((id) => v.includes(parentOf(id)))] })} />
      {districts.length > 0 && (
        <ChipGroup label="District (optional)" options={districts} value={selectedDists} onChange={(v) => set({ location_ids: [...selectedDivs, ...v] })} />
      )}
      <ChipGroup label="Education" options={lk.education_levels.map((r) => ({ value: r.id, label: r.name }))} value={value.education_level_ids || []} onChange={(v) => set({ education_level_ids: v })} />
      <ChipGroup label="Occupation" options={lk.occupations.map((r) => ({ value: r.id, label: r.name }))} value={value.occupation_ids || []} onChange={(v) => set({ occupation_ids: v })} />
      <div className="space-y-1">
        <Checkbox label="Verified members only" checked={!!value.verified} onChange={(e) => set({ verified: e.target.checked })} />
        <Checkbox label="With photo" checked={!!value.with_photo} onChange={(e) => set({ with_photo: e.target.checked })} />
      </div>
    </div>
  );
}

/** Filters ⇄ URL query string, so searches can be shared and survive reloads. */
const ARRAYS = ['religion_ids', 'marital_statuses', 'education_level_ids', 'occupation_ids', 'location_ids'] as const;
const NUMERIC_ARRAYS = new Set(['religion_ids', 'education_level_ids', 'occupation_ids', 'location_ids']);

export function filtersFromQuery(q: URLSearchParams): Filters {
  const f: Record<string, unknown> = {};
  for (const k of ['gender', 'age_min', 'age_max', 'height_min_cm', 'height_max_cm', 'sort']) { const v = q.get(k); if (v) f[k] = v; }
  for (const k of ARRAYS) { const v = q.get(k); if (v) f[k] = v.split(',').filter(Boolean).map((x) => (NUMERIC_ARRAYS.has(k) ? Number(x) : x)); }
  if (q.get('verified') === '1') f.verified = true;
  if (q.get('with_photo') === '1') f.with_photo = true;
  return f as Filters;
}

export function filtersToQuery(f: Filters): Record<string, string> {
  const out: Record<string, string> = {};
  Object.entries(f).forEach(([k, v]) => {
    if (Array.isArray(v)) { if (v.length) out[k] = v.join(','); }
    else if (typeof v === 'boolean') { if (v) out[k] = '1'; }
    else if (v !== undefined && v !== '') out[k] = String(v);
  });
  return out;
}

/**
 * Same filters in the shape the API validates (booleans and arrays).
 * A division with some of its districts picked is narrowed to those districts (the API matches a division's whole tree).
 */
export function filtersToApi(f: Filters, districts: { id: number; parent_id: number | null }[] = []): Record<string, unknown> {
  const out: Record<string, unknown> = {};
  if (f.location_ids?.length && districts.length) {
    const picked = districts.filter((d) => f.location_ids!.includes(d.id));
    const narrowed = new Set(picked.map((d) => d.parent_id));
    f = { ...f, location_ids: f.location_ids.filter((id) => !narrowed.has(id)) };
  }
  Object.entries(f).forEach(([k, v]) => {
    if (Array.isArray(v)) { if (v.length) out[k] = v; }
    else if (typeof v === 'boolean') { if (v) out[k] = 1; }
    else if (v !== undefined && v !== '') out[k] = v;
  });
  return out;
}
