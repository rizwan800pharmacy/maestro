import * as SecureStore from "expo-secure-store";
import { api } from "./api";
import { removePushInstallation } from "./push-notifications";

export type Session = {
  user?: { id?: string; name: string; email?: string; phone?: string };
  organization?: { id?: string; type: "customer" | "supplier"; name?: string };
};

export type PortalRecord = Record<string, unknown>;
export type Dashboard = {
  organization: { id: string; name: string; status: string };
  profile: PortalRecord;
  summary: Record<string, number>;
  requirements?: PortalRecord[];
  quotations: PortalRecord[];
  bookings: PortalRecord[];
  payments: PortalRecord[];
  finance?: { invoices?: PortalRecord[]; billing_invoices?: PortalRecord[]; contracts?: PortalRecord[]; payouts?: PortalRecord[] };
  notifications: PortalRecord[];
  team: PortalRecord[];
  warehouses?: PortalRecord[];
};

export type WarehouseOption = { key: string; label: string };
export type WarehouseOptions = Record<string, WarehouseOption[]>;

export async function credentials() {
  const [token, rawSession] = await Promise.all([
    SecureStore.getItemAsync("logisti_access_token"),
    SecureStore.getItemAsync("logisti_session"),
  ]);
  return {
    token,
    session: rawSession ? (JSON.parse(rawSession) as Session) : null,
  };
}

export async function portalApi<T>(path: string, init: RequestInit = {}) {
  const token = await SecureStore.getItemAsync("logisti_access_token");
  if (!token) throw new Error("Please sign in to continue.");
  return api<T>(path, init, token);
}

export const loadDashboard = (supplier: boolean) =>
  portalApi<Dashboard>(supplier ? "/supplier/dashboard" : "/account/dashboard");

export const getWarehouseOptions = () =>
  api<WarehouseOptions>("/warehouse-options");

export async function logout() {
  const token = await SecureStore.getItemAsync("logisti_access_token");
  if (token) {
    await removePushInstallation(token).catch(() => undefined);
    await api("/auth/logout", { method: "POST" }, token).catch(() => undefined);
  }
  await Promise.all([
    SecureStore.deleteItemAsync("logisti_access_token"),
    SecureStore.deleteItemAsync("logisti_session"),
  ]);
}
