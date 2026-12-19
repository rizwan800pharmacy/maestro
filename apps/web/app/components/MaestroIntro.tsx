'use client';
import { useState } from 'react';

export function MaestroIntro() {
  const [visible, setVisible] = useState(true);
  if (!visible) return null;
  return <div className="maestro-intro" role="status" aria-label="Loading Maestro Rent a Car" onAnimationEnd={(event) => { if (event.target === event.currentTarget) setVisible(false); }}>
    <div className="maestro-intro-glow" />
    <div className="maestro-intro-content">
      <img className="maestro-intro-logo" src="/assets/maestro/logo.png" alt="Maestro Rent a Car" />
      <span className="maestro-intro-line"><i /></span>
      <span className="maestro-intro-caption">YOUR NEXT GREAT DRIVE</span>
    </div>
  </div>;
}
