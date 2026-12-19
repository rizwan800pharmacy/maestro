import React, { createContext, useContext, ReactNode, useMemo } from 'react';
import { useAuth } from './AuthContext';

interface FeatureContextType {
  enabledFeatures: string[];
  hasFeature: (featureKey: string) => boolean;
}

const FeatureContext = createContext<FeatureContextType | null>(null);

export function FeatureProvider({ children }: { children: ReactNode }) {
  const { enabledFeatures, hasFeature } = useAuth();

  const value = useMemo(
    () => ({
      enabledFeatures,
      hasFeature,
    }),
    [enabledFeatures, hasFeature]
  );

  return <FeatureContext.Provider value={value}>{children}</FeatureContext.Provider>;
}

export function useFeatures(): FeatureContextType {
  const context = useContext(FeatureContext);
  if (!context) {
    throw new Error('useFeatures must be used within a FeatureProvider');
  }
  return context;
}
