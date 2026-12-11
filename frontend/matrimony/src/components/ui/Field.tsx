import { forwardRef, useId, type InputHTMLAttributes, type ReactNode, type SelectHTMLAttributes, type TextareaHTMLAttributes } from 'react';

const control = 'w-full min-h-11 rounded-lg border bg-white px-3 text-[15px] text-ink placeholder:text-zinc-400 transition-colors focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:bg-zinc-50';
const tone = (error?: string) => (error ? 'border-red-400' : 'border-border');

interface Wrap { label?: string; error?: string; hint?: string; required?: boolean; className?: string }

export function FieldWrap({ id, label, error, hint, required, className = '', children }: Wrap & { id: string; children: ReactNode }) {
  return (
    <div className={className}>
      {label && <label htmlFor={id} className="mb-1.5 block text-sm font-semibold text-ink">{label}{required && <span className="text-primary"> *</span>}</label>}
      {children}
      {error ? <p className="mt-1 text-sm text-red-600" role="alert">{error}</p> : hint ? <p className="mt-1 text-xs text-muted">{hint}</p> : null}
    </div>
  );
}

export const Input = forwardRef<HTMLInputElement, InputHTMLAttributes<HTMLInputElement> & Wrap>(function Input({ label, error, hint, required, className, ...rest }, ref) {
  const id = useId();
  return <FieldWrap id={id} label={label} error={error} hint={hint} required={required} className={className}><input ref={ref} id={id} required={required} aria-invalid={!!error} className={`${control} ${tone(error)}`} {...rest} /></FieldWrap>;
});

export function Textarea({ label, error, hint, required, className, ...rest }: TextareaHTMLAttributes<HTMLTextAreaElement> & Wrap) {
  const id = useId();
  return <FieldWrap id={id} label={label} error={error} hint={hint} required={required} className={className}><textarea id={id} required={required} aria-invalid={!!error} className={`${control} ${tone(error)} min-h-28 py-2.5`} {...rest} /></FieldWrap>;
}

type Option = { value: string | number; label: string };
export function Select({ label, error, hint, required, className, options, placeholder = 'Select', ...rest }: SelectHTMLAttributes<HTMLSelectElement> & Wrap & { options: Option[]; placeholder?: string | false }) {
  const id = useId();
  return (
    <FieldWrap id={id} label={label} error={error} hint={hint} required={required} className={className}>
      <select id={id} required={required} aria-invalid={!!error} className={`${control} ${tone(error)} pr-8`} {...rest}>
        {placeholder !== false && <option value="">{placeholder}</option>}
        {options.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
      </select>
    </FieldWrap>
  );
}

export function Checkbox({ label, className = '', ...rest }: InputHTMLAttributes<HTMLInputElement> & { label: ReactNode }) {
  return (
    <label className={`flex min-h-9 cursor-pointer items-start gap-2.5 text-sm text-ink ${className}`}>
      <input type="checkbox" className="mt-0.5 h-4.5 w-4.5 shrink-0 accent-primary" {...rest} />
      <span>{label}</span>
    </label>
  );
}

/** Toggle chips for multi-select filters. */
export function ChipGroup<T extends string | number>({ label, options, value, onChange }: { label?: string; options: { value: T; label: string }[]; value: T[]; onChange: (v: T[]) => void }) {
  const toggle = (v: T) => onChange(value.includes(v) ? value.filter((x) => x !== v) : [...value, v]);
  return (
    <fieldset>
      {label && <legend className="mb-2 text-sm font-semibold text-ink">{label}</legend>}
      <div className="flex flex-wrap gap-2">
        {options.map((o) => {
          const on = value.includes(o.value);
          return (
            <button key={o.value} type="button" onClick={() => toggle(o.value)} aria-pressed={on}
              className={`min-h-9 rounded-full border px-3 text-sm font-medium transition-colors ${on ? 'border-primary bg-primary-soft text-primary' : 'border-border bg-white text-ink hover:bg-zinc-50'}`}>
              {o.label}
            </button>
          );
        })}
      </div>
    </fieldset>
  );
}
