/**
 * API client wired to Laravel 11 REST API (/api/v1/finance/...).
 * Falls back gracefully to local interactive state when the backend isn't running.
 */
const API_BASE = import.meta.env.VITE_API_BASE_URL || '/api/v1/finance';

export async function checkBackendHealth() {
  try {
    const controller = new AbortController();
    const id = setTimeout(() => controller.abort(), 1800);
    const res = await fetch(`${API_BASE}/external/dashboard-summary`, {
      method: 'GET',
      headers: { Accept: 'application/json' },
      signal: controller.signal,
    });
    clearTimeout(id);
    // Any HTTP response (even 401/403 from Sanctum) proves Laravel is reachable.
    return res.status < 500;
  } catch {
    return false;
  }
}

export async function apiRequest(path, options = {}, token = null) {
  const headers = {
    'Content-Type': 'application/json',
    Accept: 'application/json',
    ...(token ? { Authorization: `Bearer ${token}` } : {}),
    ...(options.headers || {}),
  };
  const res = await fetch(`${API_BASE}${path}`, { ...options, headers });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) {
    throw new Error(data.message || `API error (${res.status})`);
  }
  return data;
}
