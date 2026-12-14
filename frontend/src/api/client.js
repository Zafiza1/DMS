const TOKEN_KEY = 'dms_token';

export function getToken() {
  return localStorage.getItem(TOKEN_KEY);
}

export function setToken(token) {
  if (token) localStorage.setItem(TOKEN_KEY, token);
  else localStorage.removeItem(TOKEN_KEY);
}

/**
 * Field-to-messages map of a failed response. Laravel's legacy `errors` map wins; `error.details` is only a
 * fallback when it is a plain map. The envelope's `details` of a constraint 422 (BUSINESS_RULE_VIOLATION) is an
 * array of violation objects, shown through `err.body.validation` / ViolationList, never as field messages.
 */
export function fieldErrors(data) {
  if (data?.errors) return data.errors;
  const details = data?.error?.details;
  return details && !Array.isArray(details) && typeof details === 'object' ? details : undefined;
}

export async function api(path, { method = 'GET', body, formData } = {}) {
  const headers = { Accept: 'application/json' };
  const token = getToken();
  if (token) headers.Authorization = `Bearer ${token}`;

  let payload;
  if (formData) {
    payload = formData;
  } else if (body !== undefined) {
    headers['Content-Type'] = 'application/json';
    payload = JSON.stringify(body);
  }

  const res = await fetch(`/api/v1${path}`, { method, headers, body: payload });

  if (res.status === 401) {
    setToken(null);
    window.location.href = '/login';
    throw new Error('Unauthenticated');
  }

  const data = await res.json().catch(() => ({}));

  if (!res.ok) {
    const err = new Error(data?.error?.message || data?.message || `HTTP ${res.status}`);
    err.status = res.status;
    err.errors = fieldErrors(data);
    err.body = data; // e.g. `validation` on a 422 constraint refusal
    throw err;
  }

  return data;
}
