import Constants from "expo-constants";
import { Platform } from "react-native";

const configured =
  process.env.EXPO_PUBLIC_API_URL ||
  Constants.expoConfig?.extra?.apiUrl ||
  "https://maestroren.omniservex.com/backend/api/v1";

const normalized = String(configured).replace(/\/$/, "");
// Android emulators resolve localhost inside the emulator, not the development Mac.
export const apiUrl = Platform.OS === "android" && /https?:\/\/(localhost|127\.0\.0\.1)(:|\/|$)/.test(normalized)
  ? normalized.replace(/https?:\/\/(localhost|127\.0\.0\.1)/, "http://10.0.2.2")
  : normalized;

type ErrorPayload = {
  message?: string;
  errors?: Record<string, string[]>;
};

export async function api<T>(
  path: string,
  init: RequestInit = {},
  token?: string,
): Promise<T> {
  const headers = new Headers(init.headers);
  headers.set("Accept", "application/json");
  if (Platform.OS === "ios" || Platform.OS === "android") { headers.set("X-Maestro-Channel", "mobile_app"); headers.set("X-Maestro-Platform", Platform.OS); }
  if (init.body) headers.set("Content-Type", "application/json");
  if (token) headers.set("Authorization", `Bearer ${token}`);

  let response: Response;
  try {
    response = await fetch(`${apiUrl}${path}`, { ...init, headers });
  } catch {
    throw new Error(
      "Unable to reach Maestro. Check your connection and try again.",
    );
  }

  const payload = (await response.json().catch(() => ({}))) as {
    data?: T;
  } & ErrorPayload;

  if (!response.ok) {
    const firstValidationError = Object.values(payload.errors || {})[0]?.[0];
    throw new Error(
      firstValidationError ||
        payload.message ||
        "Unable to complete this request.",
    );
  }

  return payload.data as T;
}
