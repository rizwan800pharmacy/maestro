import * as SecureStore from 'expo-secure-store';
import { Platform } from 'react-native';
import { api } from './api';

const tokenKey = 'maestro_customer_access_token';
export type Customer = { name: string; channel: 'phone' | 'email'; identifier: string; profile_email?: string | null; date_of_birth?: string | null; preferred_locale: 'en' | 'ar'; testing_mode: boolean };
type Challenge = { challenge_id: string; testing_code?: string };
type Verified = { token: string; name: string; preferred_locale: 'en' | 'ar' };
export const customerToken = () => SecureStore.getItemAsync(tokenKey);
export const requestCode = (channel: 'phone' | 'email', identifier: string, locale: 'en' | 'ar') => api<Challenge>('/maestro-customer-auth/request', { method: 'POST', body: JSON.stringify({ channel, identifier, locale, sales_channel: 'mobile_app', app_platform: Platform.OS }) });
export async function verifyCode(challenge_id: string, code: string) { const result = await api<Verified>('/maestro-customer-auth/verify', { method: 'POST', body: JSON.stringify({ challenge_id, code }) }); await SecureStore.setItemAsync(tokenKey, result.token); return result; }
export const getCustomer = (token: string) => api<Customer>('/maestro-customer-auth/me', {}, token);
export const saveProfile = (token: string, data: { name: string; profile_email: string | null; date_of_birth: string | null }) => api<Customer>('/maestro-customer-auth/me', { method: 'PATCH', body: JSON.stringify(data) }, token);
export const customerList = (token: string, section: string) => api<Record<string, unknown>[]>(`/maestro-customer-auth/${section}`, {}, token);
export async function logoutCustomer(token: string) { try { await api('/maestro-customer-auth/logout', { method: 'POST' }, token); } finally { await SecureStore.deleteItemAsync(tokenKey); } }

export async function deleteCustomerAccount(token: string) { await api('/maestro-customer-auth/me', { method: 'DELETE' }, token); await SecureStore.deleteItemAsync(tokenKey); }
