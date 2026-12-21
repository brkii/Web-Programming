const apiBase = new URL('../../../backend/', import.meta.url);
let token = '';
try { token = globalThis.sessionStorage?.getItem('pitstop-token') || ''; } catch {}
export const getToken = () => token;
export function setToken(value) {
 token = value || '';
 try { if (token) sessionStorage.setItem('pitstop-token', token); else sessionStorage.removeItem('pitstop-token'); } catch {}
}
export class ApiError extends Error {
 constructor(message, status) { super(message); this.status = status; }
}
export async function request(path, {method = 'GET', data, authenticated = true} = {}) {
 const controller = new AbortController();
 const timeout = setTimeout(() => controller.abort(), 20000);
 const headers = {Accept: 'application/json'};
 const sentToken = token;
 if (authenticated && sentToken) headers.Authorization = `Bearer ${sentToken}`;
 if (data !== undefined) headers['Content-Type'] = 'application/json';
 try {
  const response = await fetch(new URL(path, apiBase), {method, headers, body: data === undefined ? undefined : JSON.stringify(data), signal: controller.signal, cache: 'no-store'});
  let body;
  try { body = await response.json(); } catch { throw new ApiError('The server returned an unreadable response. Please try again.', response.status); }
  if (!response.ok) {
   if (response.status === 401 && authenticated && sentToken === token) {
    setToken('');
    if (typeof window !== 'undefined') window.dispatchEvent(new CustomEvent('session-expired'));
   }
   throw new ApiError(body.error || (response.status === 403 ? 'You do not have permission for this action.' : 'The request could not be completed.'), response.status);
  }
  return body;
 } catch (error) {
  if (error instanceof ApiError) throw error;
  throw new ApiError(error.name === 'AbortError' ? 'The request timed out. Please try again.' : 'Cannot reach the server. Check your connection and try again.', 0);
 } finally { clearTimeout(timeout); }
}
