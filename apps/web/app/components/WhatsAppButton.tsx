'use client';
import { useEffect, useState } from 'react';
import { MessageCircle } from 'lucide-react';
import { readAttributedWhatsApp } from '../lib/attribution';

export function WhatsAppButton() {
  const message = encodeURIComponent('Hello LOGISTI, I would like help with warehouse space and logistics services.');
  const [href, setHref] = useState(`https://wa.me/97143881244?text=${message}`);
  useEffect(() => {
    const refresh = () => setHref(readAttributedWhatsApp() || `https://wa.me/97143881244?text=${message}`);
    refresh(); window.addEventListener('logisti-attribution', refresh);
    return () => window.removeEventListener('logisti-attribution', refresh);
  }, [message]);
  return <a className="whatsapp-float" href={href} target="_blank" rel="noopener noreferrer" aria-label="Chat with LOGISTI on WhatsApp"><MessageCircle size={25} fill="currentColor"/><span>Chat on WhatsApp</span></a>;
}
