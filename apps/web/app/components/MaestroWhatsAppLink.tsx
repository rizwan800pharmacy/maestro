'use client';
import { useEffect, useState, type ReactNode } from 'react';
import { readAttributedWhatsApp } from '../lib/attribution';

const fallback = '15551740914';
const message = encodeURIComponent('Hello Maestro, I am interested in renting a vehicle.');
export default function MaestroWhatsAppLink({children,className}:{children:ReactNode;className?:string}) {
  const [phone,setPhone] = useState(fallback);
  const [attributed,setAttributed] = useState<string | null>(null);
  useEffect(() => {
    const refresh = () => setAttributed(readAttributedWhatsApp());
    refresh(); window.addEventListener('logisti-attribution',refresh);
    fetch('/backend/api/v1/public/whatsapp').then(r=>r.ok?r.json():null).then(p=>{const n=p?.data?.phone;if(typeof n==='string' && /^[1-9]\d{7,14}$/.test(n))setPhone(n);}).catch(()=>{});
    return () => window.removeEventListener('logisti-attribution',refresh);
  },[]);
  const href = attributed?.startsWith(`https://wa.me/${phone}?`) ? attributed : `https://wa.me/${phone}?text=${message}`;
  return <a className={className} href={href} target="_blank" rel="noopener noreferrer" aria-label="Chat with Maestro on WhatsApp">{children}</a>;
}
