import { api } from './api';
export const site = 'https://maestroren.omniservex.com';
export type Vehicle = { id:string; public_id:string; name:string; brand:string; year:number; category:string; branch:string; seats:number; bags:number; transmission:string; fuel:string; daily_rate:string; weekly_rate:string; monthly_rate:string; deposit:string; image_url:string; image_gallery?:string[]|null; video_url?:string|null; description?:string; features?:string[]; quote?:{days:number;subtotal:number;tax_amount:number;total_amount:number;deposit:number;currency:string} };
export const vehicleImage = (path:string) => path.startsWith('https://') ? path : `${site}${path}`;
export const listVehicles = (query='') => api<Vehicle[]>(`/rental/vehicles${query ? `?${query}` : ''}`);
export const listLocations = () => api<{public_id:string;name:string;name_ar:string|null}[]>('/rental/locations');
export const getVehicle = (id:string) => api<Vehicle>(`/rental/vehicles/${encodeURIComponent(id)}`);
export const requestRental = (details:Record<string, unknown>) => api<{reference:string;status:string;message:string;hold_expires_at?:string|null}>('/rental/requests',{method:'POST',body:JSON.stringify(details)});
export const requestSupport = (details:Record<string, unknown>) => api<{reference:string;status:string}>('/rental/service-requests',{method:'POST',body:JSON.stringify(details)});
