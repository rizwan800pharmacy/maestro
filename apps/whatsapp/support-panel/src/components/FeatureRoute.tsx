import React from 'react';
import { useFeatures } from '@/contexts/FeatureContext';

interface FeatureRouteProps {
  featureKey: string;
  children: React.ReactNode;
}

const FeatureRoute: React.FC<FeatureRouteProps> = ({ featureKey, children }) => {
  const { hasFeature } = useFeatures();

  if (!hasFeature(featureKey)) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-background">
        <div className="text-center">
          <h1 className="text-2xl font-bold text-foreground mb-2">Feature Unavailable</h1>
          <p className="text-muted-foreground">
            This module is not enabled for your tenant plan.
          </p>
        </div>
      </div>
    );
  }

  return <>{children}</>;
};

export default FeatureRoute;
