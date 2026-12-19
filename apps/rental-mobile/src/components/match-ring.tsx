import { useEffect, useState } from "react";
import { Animated, StyleSheet, Text, View } from "react-native";
import { colors } from "@/constants/logisti-theme";

const SEGMENTS = 28;

export function MatchRing({
  score,
  size = 68,
  label = true,
}: {
  score: number;
  size?: number;
  label?: boolean;
}) {
  const safeScore = Math.max(0, Math.min(100, score));
  const [progress] = useState(() => new Animated.Value(0));
  const radius = size / 2 - (size <= 48 ? 3 : 4);
  const strokeWidth = size <= 48 ? 1.5 : 2;
  const tickHeight = size <= 48 ? 3.5 : 5;

  useEffect(() => {
    progress.setValue(0);
    Animated.timing(progress, {
      toValue: safeScore,
      duration: 700,
      useNativeDriver: true,
    }).start();
  }, [progress, safeScore]);

  return (
    <View style={[styles.wrap, { width: size, height: size }]}>
      {Array.from({ length: SEGMENTS }, (_, index) => {
        const threshold = ((index + 1) / SEGMENTS) * 100;
        const angle = (index * 360) / SEGMENTS - 90;
        const radians = (angle * Math.PI) / 180;
        return (
          <Animated.View
            key={index}
            style={[
              styles.tick,
              {
                width: strokeWidth,
                height: tickHeight,
                left: size / 2 + Math.cos(radians) * radius - strokeWidth / 2,
                top: size / 2 + Math.sin(radians) * radius - tickHeight / 2,
                transform: [{ rotate: `${angle + 90}deg` }],
                opacity: progress.interpolate({
                  inputRange: [Math.max(0, threshold - 0.5), threshold],
                  outputRange: [0.15, 1],
                  extrapolate: "clamp",
                }),
              },
            ]}
          />
        );
      })}
      <View style={styles.copy}>
        <Text style={[styles.value, { fontSize: size * 0.22 }]}>{safeScore}%</Text>
        {label ? (
          <Text style={[styles.label, { fontSize: Math.max(6, size * 0.09) }]}>
            MATCH
          </Text>
        ) : null}
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  wrap: {
    alignItems: "center",
    justifyContent: "center",
    borderRadius: 999,
    backgroundColor: "rgba(255,255,255,.92)",
  },
  tick: {
    position: "absolute",
    borderRadius: 2,
    backgroundColor: colors.brand,
  },
  copy: { alignItems: "center", justifyContent: "center" },
  value: { fontWeight: "600", color: colors.ink },
  label: {
    marginTop: 1,
    fontWeight: "600",
    letterSpacing: 0.5,
    color: colors.muted,
  },
});
