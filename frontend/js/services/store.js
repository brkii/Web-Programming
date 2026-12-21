import {request, getToken} from './api.js';
import {session} from './auth.js';
export {session} from './auth.js';
const resources = {users:'users', vehicles:'vehicles', services:'services', parts:'parts', requests:'service-requests', orders:'service-orders', items:'service-order-items', tickets:'support-tickets', messages:'ticket-messages'};
export const db = Object.fromEntries(Object.keys(resources).map(key => [key, []]));
export let people = [];
export const find = (table, id) => db[table]?.find(row => row.id === Number(id));
export const personName = id => find('users', id)?.full_name || people.find(user => user.id === Number(id))?.full_name || (id ? `User #${id}` : 'Unassigned');
export function clearData() { for (const key of Object.keys(resources)) db[key] = []; people = []; }
export async function refresh() {
 const token = getToken();
 const entries = Object.entries(resources);
 const values = await Promise.all([...entries.map(([,path]) => request(path)), request('people')]);
 if (!token || getToken() !== token) return;
 entries.forEach(([key], index) => { db[key] = values[index]; });
 people = values[entries.length];
 const user = find('users', session.userId); if (user) { session.user = user; session.role = user.role; }
}
export async function save(table, values, id) {
 return request(resources[table] + (id ? `/${id}` : ''), {method: id ? 'PUT' : 'POST', data: values});
}
export const remove = (table, id) => request(`${resources[table]}/${id}`, {method: 'DELETE'});
export const decodeVin = vin => request('vin/' + encodeURIComponent(vin));
export const customerVehicles = () => db.vehicles.filter(vehicle => vehicle.user_id === session.userId);
export const visibleRequests = () => db.requests;
export const visibleTickets = () => db.tickets;
export const money = value => new Intl.NumberFormat('en-BA', {style:'currency', currency:'BAM'}).format(value || 0);
export async function updateRequest(id, status, mechanicId) {
 const order = db.orders.find(row => row.service_request_id === Number(id));
 if (order) return save('orders', {status, ...(mechanicId !== undefined ? {mechanic_id: mechanicId} : {})}, order.id);
 if (status === 'Approved') {
  const serviceRequest = find('requests', id);
  return save('orders', {service_request_id: Number(id), mechanic_id: mechanicId ?? null, estimated_cost: find('services', serviceRequest.service_id)?.standard_price ?? '0.00'});
 }
 return save('requests', {status}, id);
}
