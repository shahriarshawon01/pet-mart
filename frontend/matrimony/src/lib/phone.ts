/** Bangladesh mobile numbers: 11 digits, 01 then an operator digit 3-9 (same rule as the server's BdMobile). */
export const BD_MOBILE = /^01[3-9]\d{8}$/;
export const PHONE_ERROR = 'Enter an 11-digit mobile number, e.g. 01712345678.';

/** Shows a stored number (+8801…, 8801…, spaced) as the 11-digit local form. */
export function toLocalPhone(value?: string | null): string {
  let digits = String(value ?? '').replace(/\D/g, '');
  if (digits.length === 13 && digits.startsWith('88')) digits = digits.slice(2);
  return digits;
}

/** Keeps only digits while typing, at most 11; a pasted +880… / 880… number loses its 88. */
export function typedPhone(value: string): string {
  const digits = value.replace(/\D/g, '');
  return (digits.startsWith('880') ? digits.slice(2) : digits).slice(0, 11);
}

/** Error text for a phone field, or undefined when it is fine. Empty passes unless required. */
export function phoneError(value: string, required = true): string | undefined {
  if (!value) return required ? 'Mobile number is required.' : undefined;
  return BD_MOBILE.test(value) ? undefined : PHONE_ERROR;
}
