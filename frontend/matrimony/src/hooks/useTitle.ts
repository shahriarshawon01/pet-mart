import { useEffect } from 'react';
import { SITE_NAME } from '@/lib/format';

export function useTitle(title?: string) {
  useEffect(() => { document.title = title ? `${title} · ${SITE_NAME}` : `${SITE_NAME} – Find your life partner`; }, [title]);
}
