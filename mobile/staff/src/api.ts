import * as SecureStore from 'expo-secure-store';

export const BASE = 'https://booksuite.net/api/v1';
const KEY = 'booksuite.token';

let token: string | null = null;
let onSignedOut: (() => void) | null = null;

export async function loadToken() {
  token = await SecureStore.getItemAsync(KEY);
  return token;
}

export async function saveToken(t: string | null) {
  token = t;
  if (t) await SecureStore.setItemAsync(KEY, t);
  else await SecureStore.deleteItemAsync(KEY);
}

export function whenSignedOut(fn: () => void) {
  onSignedOut = fn;
}

export class ApiError extends Error {
  status: number;
  data: any;
  constructor(message: string, status: number, data: any) {
    super(message);
    this.status = status;
    this.data = data;
  }
}

export async function api<T = any>(path: string, opts: { method?: string; body?: any } = {}): Promise<T> {
  let res: Response;
  try {
    res = await fetch(BASE + path, {
      method: opts.method || 'GET',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        ...(token ? { Authorization: 'Bearer ' + token } : {}),
      },
      body: opts.body ? JSON.stringify(opts.body) : undefined,
    });
  } catch {
    throw new ApiError('No connection. Check your Wi-Fi or mobile signal and try again.', 0, null);
  }
  let data: any = null;
  try {
    data = await res.json();
  } catch {}
  if (res.status === 401 && token && path !== '/login') {
    await saveToken(null);
    onSignedOut?.();
  }
  if (!res.ok) {
    const first = data?.errors ? (Object.values(data.errors)[0] as string[])?.[0] : null;
    throw new ApiError(first || data?.message || data?.error || 'Something went wrong. Please try again.', res.status, data);
  }
  return data as T;
}

export type Venue = { id: number; slug: string; name: string; role: string; colour: string; ink: string; modules: string[]; locked: boolean };
export type Me = { user: { id: number; name: string; email: string; admin: boolean }; venues: Venue[] };
