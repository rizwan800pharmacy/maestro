import Constants from "expo-constants";
import { Alert, Linking } from "react-native";

export async function openWhatsApp(message: string): Promise<void> {
  const number = String(Constants.expoConfig?.extra?.whatsappNumber || "15551740914").replace(/\D/g, "");
  try {
    await Linking.openURL(`https://wa.me/${number}?text=${encodeURIComponent(message)}`);
  } catch {
    Alert.alert("Unable to open WhatsApp", "Please check your connection and try again.");
  }
}
