import axios, { AxiosError } from 'axios';
import { toast } from 'sonner';

const BASE = import.meta.env.VITE_API_BASE_URL || '/api/v1/matrimony';
const TOKEN_KEY = 'biye_token';

export function getToken(): string | null {
  try { return localStorage.getItem(TOKEN_KEY); } catch { return null; }
}
export function setToken(token: string | null) {
  try { token ? localStorage.setItem(TOKEN_KEY, token) : localStorage.removeItem(TOKEN_KEY); } catch { /* storage unavailable */ }
}

/** Envelope used by the platform API: { success, message, data, meta }. */
export interface Envelope<T> { success: boolean; message?: string; data: T; meta?: PageMeta & Record<string, unknown> }
export interface PageMeta { current_page: number; last_page: number; total?: number; per_page?: number }

export const http = axios.create({ baseURL: BASE, timeout: 20000, headers: { Accept: 'application/json' } });

http.interceptors.request.use((config) => {
  const token = getToken();
  if (token) config.headers.Authorization = `Bearer ${token}`;
  return config;
});

http.interceptors.response.use(undefined, (error: AxiosError<{ message?: string }>) => {
  const url = error.config?.url || '';
  if (error.response?.status === 401 && getToken() && !url.includes('/auth/')) {
    setToken(null);
    window.dispatchEvent(new Event('biye:logout'));
    toast.error('Your session has expired. Please log in again.');
  }
  return Promise.reject(error);
});

/** GET/POST/PUT/DELETE that return the whole envelope. */
export const api = {
  get: <T>(url: string, params?: object) => http.get<Envelope<T>>(url, { params }).then((r) => r.data),
  post: <T = unknown>(url: string, body?: object | FormData) => http.post<Envelope<T>>(url, body).then((r) => r.data),
  put: <T = unknown>(url: string, body?: object) => http.put<Envelope<T>>(url, body).then((r) => r.data),
  del: <T = unknown>(url: string) => http.delete<Envelope<T>>(url).then((r) => r.data),
};

/** The server's message for a failed call, or a generic one. */
export function errorMessage(err: unknown, fallback = 'Something went wrong. Please try again.'): string {
  const e = err as AxiosError<{ message?: string; errors?: Record<string, string[]> }>;
  if (!e?.response) return e?.code === 'ECONNABORTED' ? 'The server took too long to respond.' : fallback;
  const data = e.response.data;
  const first = data?.errors ? Object.values(data.errors)[0]?.[0] : undefined;
  return first || data?.message || fallback;
}

export function errorCode(err: unknown): string | undefined {
  return (err as AxiosError<{ code?: string }>)?.response?.data?.code;
}

/** Why a QUOTA_EXCEEDED happened: 'no_plan' (plan lacks the feature) or 'used_up' (all credits spent). */
export function errorReason(err: unknown): string | undefined {
  return (err as AxiosError<{ reason?: string }>)?.response?.data?.reason;
}

export function fieldErrors(err: unknown): Record<string, string> {
  const errors = (err as AxiosError<{ errors?: Record<string, string[]> }>)?.response?.data?.errors || {};
  return Object.fromEntries(Object.entries(errors).map(([k, v]) => [k, v[0]]));
}

/** Only same-site paths are allowed as a post-login redirect (blocks //evil.com and /\evil.com). */
export function safeRedirect(value: string | null, fallback = '/dashboard'): string {
  if (!value || !value.startsWith('/') || value.startsWith('//') || value.startsWith('/\\') || value.includes('\\')) return fallback;
  return value;
}
