import Constants from "expo-constants";
import { Alert, Linking } from "react-native";
import { api } from "@/services/api";

export async function openWhatsApp(message: string): Promise<void> {
  let number = String(Constants.expoConfig?.extra?.whatsappNumber || "15551740914").replace(/\D/g, "");
  try {
    const settings = await api<{phone?: string}>("/public/whatsapp");
    if (typeof settings?.phone === "string" && /^[1-9]\d{7,14}$/.test(settings.phone)) number = settings.phone;
  } catch { /* Use the configured fallback when the settings service is unavailable. */ }
  try {
    await Linking.openURL(`https://wa.me/${number}?text=${encodeURIComponent(message)}`);
  } catch {
    Alert.alert("Unable to open WhatsApp", "Please check your connection and try again.");
  }
}
