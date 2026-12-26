/**
 * Shared HTTP client for all 8 SmartSchool Ethiopia module groups.
 * Sends Authorization: Bearer <token>, X-School-Id, X-Request-Id, and Accept-Language.
 */
import i18n from '../i18n';

const API_ROOT = import.meta.env.VITE_API_ROOT || '/api/v1';

export function getStoredToken() {
  return typeof window !== 'undefined' ? window.localStorage.getItem('smis_token') : null;
}

export function setStoredToken(token) {
  if (typeof window === 'undefined') return;
  if (token) {
    window.localStorage.setItem('smis_token', token);
  } else {
    window.localStorage.removeItem('smis_token');
  }
}

export async function apiFetch(path, options = {}) {
  const token = options.token ?? getStoredToken();
  const requestId = (typeof crypto !== 'undefined' && crypto.randomUUID)
    ? crypto.randomUUID()
    : `req-${Date.now()}-${Math.random().toString(16).slice(2)}`;

  const headers = {
    'Content-Type': 'application/json',
    Accept: 'application/json',
    'X-Request-Id': requestId,
    'Accept-Language': i18n.language || 'en',
    ...(options.schoolId ? { 'X-School-Id': String(options.schoolId) } : {}),
    ...(token ? { Authorization: `Bearer ${token}` } : {}),
    ...(options.headers || {}),
  };

  const res = await fetch(`${API_ROOT}${path}`, {
    ...options,
    headers,
  });

  const payload = await res.json().catch(() => ({}));
  if (!res.ok) {
    const err = new Error(payload.message || `API request failed (${res.status})`);
    err.status = res.status;
    err.code = payload.error?.code || 'INTERNAL_ERROR';
    err.details = payload.error?.details || {};
    throw err;
  }

  return payload;
}

export async function checkApiHealth() {
  try {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 2000);
    const res = await fetch(`${API_ROOT}/tech/ops/health`, {
      headers: { Accept: 'application/json' },
      signal: controller.signal,
    });
    clearTimeout(timer);
    return res.ok;
  } catch {
    return false;
  }
}
