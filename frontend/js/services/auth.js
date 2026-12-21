import {request, getToken, setToken} from './api.js';
export const session = {role: null, userId: null, user: null};
function identify(user) { Object.assign(session, {user, role: user.role, userId: user.id}); return user; }
export async function restore() {
 if (!getToken()) return null;
 return identify(await request('auth/me'));
}
export async function login(data) {
 const response = await request('auth/login', {method: 'POST', data, authenticated: false});
 setToken(response.token); return identify(response.user);
}
export async function register(data) {
 const response = await request('auth/register', {method: 'POST', data, authenticated: false});
 setToken(response.token); return identify(response.user);
}
export function logout() { setToken(''); Object.assign(session, {role: null, userId: null, user: null}); }
