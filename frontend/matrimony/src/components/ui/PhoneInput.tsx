import { forwardRef, type InputHTMLAttributes } from 'react';
import { Input } from './Field';
import { typedPhone } from '@/lib/phone';

type Props = Omit<InputHTMLAttributes<HTMLInputElement>, 'onChange' | 'value'> & {
  label?: string;
  error?: string;
  hint?: string;
  value: string;
  /** Called with digits only, at most 11. */
  onValue: (digits: string) => void;
};

/** Bangladesh mobile number field: digits only, 11 at most, numeric keypad on phones. */
export const PhoneInput = forwardRef<HTMLInputElement, Props>(function PhoneInput({ onValue, ...rest }, ref) {
  return (
    <Input
      ref={ref}
      type="tel"
      inputMode="numeric"
      autoComplete="tel-national"
      placeholder="01XXXXXXXXX"
      onChange={(e) => onValue(typedPhone(e.target.value))}
      {...rest}
    />
  );
});
