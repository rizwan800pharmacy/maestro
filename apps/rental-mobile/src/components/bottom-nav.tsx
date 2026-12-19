import { useEffect, useState } from "react";
import { Href, router } from "expo-router";
import { Pressable, StyleSheet, Text, View } from "react-native";
import { useSafeAreaInsets } from "react-native-safe-area-context";
import { openWhatsApp } from "@/services/whatsapp";
import { Ionicons } from "@expo/vector-icons";
import { colors } from "@/constants/logisti-theme";
import * as SecureStore from "expo-secure-store";

type IconName = React.ComponentProps<typeof Ionicons>["name"];
const customerItems: {
  icon: IconName;
  activeIcon: IconName;
  label: string;
  path: Href;
  main?: boolean;
}[] = [
  {
    icon: "calendar-outline",
    activeIcon: "calendar",
    label: "Bookings",
    path: "/account?section=bookings",
  },
  {
    icon: "swap-horizontal-outline",
    activeIcon: "swap-horizontal",
    label: "Offers",
    path: "/account?section=offers",
  },
  {
    icon: "search",
    activeIcon: "search",
    label: "Explore",
    path: "/home",
    main: true,
  },
  {
    icon: "heart-outline",
    activeIcon: "heart",
    label: "Saved",
    path: "/account?section=saved",
  },
  {
    icon: "person-outline",
    activeIcon: "person",
    label: "Account",
    path: "/account?section=profile",
  },
];

const supplierItems: typeof customerItems = [
  { icon: "business-outline", activeIcon: "business", label: "Warehouses", path: "/account?section=warehouses" },
  { icon: "swap-horizontal-outline", activeIcon: "swap-horizontal", label: "Offers", path: "/account?section=offers" },
  { icon: "search", activeIcon: "search", label: "Explore", path: "/home", main: true },
  { icon: "calendar-outline", activeIcon: "calendar", label: "Bookings", path: "/account?section=bookings" },
  { icon: "person-outline", activeIcon: "person", label: "Account", path: "/account?section=profile" },
];

export function BottomNav({ active = "Explore", supplier }: { active?: string; supplier?: boolean }) {
  const [sessionSupplier, setSessionSupplier] = useState(false);
  const insets = useSafeAreaInsets();
  useEffect(() => {
    if (supplier !== undefined) return;
    SecureStore.getItemAsync("logisti_session").then((raw) => {
      if (!raw) return;
      try { setSessionSupplier(JSON.parse(raw)?.organization?.type === "supplier"); } catch { setSessionSupplier(false); }
    }).catch(() => undefined);
  }, [supplier]);
  const items = (supplier ?? sessionSupplier) ? supplierItems : customerItems;
  return (
    <View style={[s.shell, { paddingBottom: insets.bottom }]}>
      <Pressable accessibilityRole="button" accessibilityLabel="Chat with LOGISTI on WhatsApp" style={s.whatsapp} onPress={() => void openWhatsApp("Hello LOGISTI, I would like help with warehouse space and logistics services.")}>
        <Ionicons name="logo-whatsapp" size={27} color="#fff" />
      </Pressable>
      <View style={s.bar}>
        {items.map((item) => {
          const selected = active === item.label;
          return (
            <Pressable
              key={item.label}
              accessibilityRole="tab"
              accessibilityState={{ selected }}
              style={[s.item, item.main && s.mainItem]}
              onPress={() => router.push(item.path)}
            >
              <View
                style={[
                  s.iconWrap,
                  item.main && s.mainIcon,
                  selected && !item.main && s.selectedIcon,
                ]}
              >
                <Ionicons
                  name={selected ? item.activeIcon : item.icon}
                  size={item.main ? 30 : 23}
                  color={
                    item.main ? "#fff" : selected ? colors.brand : "#8795A7"
                  }
                />
              </View>
              <Text
                style={[
                  s.label,
                  selected && s.active,
                  item.main && s.mainLabel,
                ]}
              >
                {item.label}
              </Text>
            </Pressable>
          );
        })}
      </View>
    </View>
  );
}

const s = StyleSheet.create({
  shell: {
    backgroundColor: "#fff",
  },
  whatsapp: {
    position: "absolute",
    right: 18,
    top: -70,
    width: 54,
    height: 54,
    borderRadius: 27,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "#20C55A",
    borderWidth: 3,
    borderColor: "#fff",
    elevation: 8,
    zIndex: 10,
    shadowColor: "#000",
    shadowOpacity: 0.18,
    shadowRadius: 8,
    shadowOffset: { width: 0, height: 3 },
  },
  bar: {
    height: 76,
    paddingHorizontal: 8,
    paddingBottom: 4,
    flexDirection: "row",
    alignItems: "center",
    borderTopWidth: 1,
    borderColor: colors.line,
    backgroundColor: "#fff",
    shadowColor: colors.ink,
    shadowOpacity: 0.1,
    shadowRadius: 16,
    shadowOffset: { width: 0, height: 7 },
    elevation: 10,
  },
  item: {
    flex: 1,
    height: 66,
    alignItems: "center",
    justifyContent: "center",
    gap: 3,
  },
  mainItem: { transform: [{ translateY: -22 }] },
  iconWrap: {
    width: 38,
    height: 34,
    alignItems: "center",
    justifyContent: "center",
    borderRadius: 13,
  },
  selectedIcon: { backgroundColor: colors.soft },
  mainIcon: {
    width: 62,
    height: 62,
    borderRadius: 31,
    borderWidth: 5,
    borderColor: colors.canvas,
    backgroundColor: colors.brand,
    shadowColor: colors.brandDark,
    shadowOpacity: 0.32,
    shadowRadius: 15,
    shadowOffset: { width: 0, height: 7 },
    elevation: 13,
  },
  label: { fontSize: 11, fontWeight: "700", color: "#8795A7" },
  active: { color: colors.brand },
  mainLabel: { marginTop: 1, color: colors.brand, fontWeight: "700" },
});
