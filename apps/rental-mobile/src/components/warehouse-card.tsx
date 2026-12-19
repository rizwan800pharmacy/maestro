import { useState } from "react";
import { Pressable, StyleSheet, Text, View } from "react-native";
import { Image, ImageSource } from "expo-image";
import { Warehouse } from "@/services/catalog";
import { colors } from "@/constants/logisti-theme";
import {
  WarehouseRequirements,
  warehouseMatch,
} from "@/services/warehouse-match";
import { MatchRing } from "@/components/match-ring";
const palettes: Record<string, [string, string]> = {
  cold: ["#DDEFFC", "#7CB6DF"],
  ambient: ["#E7E1D7", "#B9A789"],
  open_yard: ["#E5EBDD", "#92A77D"],
  fulfilment: ["#E9E3F4", "#9C87BE"],
};
const listingImages: Record<string, ImageSource> = {
  ambient: require("../../assets/images/warehouses/ambient.jpg"),
  cold: require("../../assets/images/warehouses/cold.jpg"),
  open_yard: require("../../assets/images/warehouses/open-yard.jpg"),
  fulfilment: require("../../assets/images/warehouses/fulfilment.jpg"),
};

function WarehousePhoto({ item }: { item: Warehouse }) {
  const remoteImage = item.image_urls?.[0];
  const [failedImage, setFailedImage] = useState<string | null>(null);
  const fallback = listingImages[item.storage_type] || listingImages.ambient;
  const source = remoteImage && failedImage !== remoteImage
    ? { uri: remoteImage }
    : fallback;

  return (
    <View style={a.photoWrap}>
      <Image
        source={source}
        style={a.photo}
        contentFit="cover"
        transition={250}
        onError={() => remoteImage && setFailedImage(remoteImage)}
      />
      <View style={a.photoShade} />
      <View style={a.typePill}>
        <Text style={a.typeText}>{item.storage_type.replace("_", " ")}</Text>
      </View>
    </View>
  );
}
export function WarehouseArt({
  type,
  compact = false,
}: {
  type: string;
  compact?: boolean;
}) {
  const [c1, c2] = palettes[type] || palettes.ambient;
  return (
    <View style={[a.art, { backgroundColor: c1 }, compact && a.compact]}>
      <View style={[a.sun, { backgroundColor: c2 }]} />
      <View style={a.building}>
        <View style={[a.roof, { borderBottomColor: c2 }]} />
        <View style={a.base}>
          <View style={a.door} />
          <View style={a.door} />
          <View style={a.door} />
        </View>
      </View>
      <View style={a.typePill}>
        <Text style={a.typeText}>{type.replace("_", " ")}</Text>
      </View>
    </View>
  );
}
export function WarehouseCard({
  item,
  onPress,
  requirements,
}: {
  item: Warehouse;
  onPress: () => void;
  requirements?: WarehouseRequirements;
}) {
  const capacity = Number(item.available_capacity_sqm).toLocaleString();
  const movement = Number(item.inbound_handling_fee || item.handling_fee || 0);
  const match = requirements ? warehouseMatch(item, requirements) : null;
  return (
    <Pressable
      style={({ pressed }) => [c.card, pressed && c.pressed]}
      onPress={onPress}
    >
      <View>
        <WarehousePhoto item={item} />
        {match ? <View style={c.matchBadge}>
          <MatchRing score={match.score} size={44} label={false} />
        </View> : null}
      </View>
      <View style={c.body}>
        <View style={c.top}>
          <Text style={c.city}>
            {item.city}, {item.country}
          </Text>
          <Text style={c.availableStatus}>● Available</Text>
        </View>
        <Text numberOfLines={1} style={c.name}>
          {item.name}
        </Text>
        <Text numberOfLines={1} style={c.supplier}>
          {item.supplier_name}
        </Text>
        <View style={c.metrics}>
          <View>
            <Text style={c.metric}>{capacity} sqm</Text>
            <Text style={c.caption}>available</Text>
          </View>
          <View style={c.divider} />
          <View>
            <Text style={c.metric}>
              AED {Number(item.indicative_rate || 0).toLocaleString()}
            </Text>
            <Text style={c.caption}>
              rent / {item.price_unit} / {item.rate_period}
            </Text>
          </View>
          {movement > 0 ? (
            <>
              <View style={c.divider} />
              <View>
                <Text style={c.metric}>AED {movement.toLocaleString()}</Text>
                <Text style={c.caption}>in / movement</Text>
              </View>
            </>
          ) : null}
          <Text style={c.arrow}>→</Text>
        </View>
      </View>
    </Pressable>
  );
}
const a = StyleSheet.create({
  photoWrap: { height: 142, overflow: "hidden", backgroundColor: colors.soft },
  photo: { width: "100%", height: "100%" },
  photoShade: {
    ...StyleSheet.absoluteFill,
    backgroundColor: "rgba(10, 31, 54, 0.08)",
  },
  art: { height: 142, overflow: "hidden", justifyContent: "flex-end" },
  compact: { height: 220 },
  sun: {
    position: "absolute",
    right: -30,
    top: -45,
    width: 150,
    height: 150,
    borderRadius: 75,
    opacity: 0.45,
  },
  building: { marginHorizontal: 35, alignItems: "center" },
  roof: {
    width: 0,
    height: 0,
    borderLeftWidth: 115,
    borderRightWidth: 115,
    borderBottomWidth: 40,
    borderLeftColor: "transparent",
    borderRightColor: "transparent",
  },
  base: {
    height: 66,
    width: 230,
    padding: 12,
    flexDirection: "row",
    gap: 10,
    backgroundColor: "#fff",
  },
  door: {
    flex: 1,
    borderWidth: 2,
    borderColor: "#C8D4DF",
    backgroundColor: "#EFF3F7",
  },
  typePill: {
    position: "absolute",
    top: 14,
    left: 14,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 20,
    backgroundColor: "rgba(13,39,68,.86)",
  },
  typeText: {
    fontSize: 10,
    fontWeight: "600",
    color: "#fff",
    textTransform: "uppercase",
    letterSpacing: 0.7,
  },
});
const c = StyleSheet.create({
  card: {
    marginBottom: 18,
    borderRadius: 20,
    overflow: "hidden",
    backgroundColor: "#fff",
    borderWidth: 1,
    borderColor: colors.line,
    shadowColor: "#152033",
    shadowOpacity: 0.07,
    shadowRadius: 14,
    shadowOffset: { width: 0, height: 6 },
    elevation: 3,
  },
  pressed: { opacity: 0.88, transform: [{ scale: 0.99 }] },
  matchBadge: { position: "absolute", right: 10, top: 10 },
  body: { padding: 16 },
  top: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
  },
  city: { fontSize: 11, fontWeight: "700", color: colors.muted },
  availableStatus: { fontSize: 10, fontWeight: "600", color: colors.success },
  name: { marginTop: 8, fontSize: 19, fontWeight: "600", color: colors.ink },
  supplier: { marginTop: 4, fontSize: 12, color: colors.muted },
  metrics: {
    marginTop: 16,
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
  },
  metric: { fontSize: 12, fontWeight: "600", color: colors.ink },
  caption: { marginTop: 2, fontSize: 8, color: colors.muted },
  divider: { height: 30, width: 1, backgroundColor: colors.line },
  arrow: { marginLeft: "auto", fontSize: 22, color: colors.brand },
});
