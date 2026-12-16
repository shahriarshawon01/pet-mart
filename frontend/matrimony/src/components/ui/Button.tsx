import type { ButtonHTMLAttributes, ReactNode } from 'react';
import { Link } from 'react-router-dom';
import { Loader2 } from 'lucide-react';

const variants = {
  primary: 'bg-primary hover:bg-primary-hover text-white shadow-sm hover:shadow-md',
  secondary: 'bg-ink hover:bg-ink/90 text-white shadow-sm',
  outline: 'bg-white border border-border hover:bg-zinc-50 text-ink',
  'outline-primary': 'bg-white border border-primary text-primary hover:bg-primary-soft',
  ghost: 'bg-transparent hover:bg-zinc-100 text-ink',
  danger: 'bg-red-600 hover:bg-red-700 text-white shadow-sm',
};
const sizes = { sm: 'min-h-9 px-3 text-sm gap-1.5', md: 'min-h-11 px-4 text-sm gap-2', lg: 'min-h-12 px-6 text-base gap-2' };

type Props = ButtonHTMLAttributes<HTMLButtonElement> & {
  variant?: keyof typeof variants; size?: keyof typeof sizes; loading?: boolean; icon?: ReactNode; to?: string; block?: boolean;
};

export function Button({ variant = 'primary', size = 'md', loading, icon, to, block, className = '', children, disabled, type = 'button', ...rest }: Props) {
  const cls = `inline-flex items-center justify-center rounded-lg font-semibold transition-all duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 ${variants[variant]} ${sizes[size]} ${block ? 'w-full' : ''} ${className}`;
  const content = <>{loading ? <Loader2 size={16} className="animate-spin" /> : icon}{children}</>;
  if (to) return <Link to={to} className={cls}>{content}</Link>;
  return <button type={type} className={cls} disabled={disabled || loading} {...rest}>{content}</button>;
}
