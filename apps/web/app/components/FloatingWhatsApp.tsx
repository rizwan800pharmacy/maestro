'use client';
import {useEffect,useState} from 'react';
import {usePathname} from 'next/navigation';
import {useWebsiteLanguage} from './WebsiteLanguage';
import {readAttributedWhatsApp} from '../lib/attribution';
import './floating-whatsapp.css';
export default function FloatingWhatsApp(){
 const pathname=usePathname();const {language}=useWebsiteLanguage();const [phone,setPhone]=useState('');const [attributed,setAttributed]=useState<string|null>(null);const ar=language==='ar';
 useEffect(()=>{const c=new AbortController();fetch('/backend/api/v1/public/whatsapp',{cache:'no-store',signal:c.signal}).then(r=>r.ok?r.json():null).then(p=>{if(typeof p?.data?.phone==='string'&&/^[1-9]\d{7,14}$/.test(p.data.phone))setPhone(p.data.phone)}).catch(()=>{});const refresh=()=>setAttributed(readAttributedWhatsApp());refresh();window.addEventListener('logisti-attribution',refresh);return()=>{c.abort();window.removeEventListener('logisti-attribution',refresh)}},[]);
 if(!phone||/^\/(admin|operations|supplier|account)(\/|$)/.test(pathname||''))return null;
 const message=encodeURIComponent(ar?'مرحباً مايسترو، أرغب بالاستفسار عن استئجار سيارة.':'Hello Maestro, I would like to ask about renting a car.');const href=attributed?.startsWith(`https://wa.me/${phone}?`)?attributed:`https://wa.me/${phone}?text=${message}`;
 return <a className="maestro-floating-whatsapp" href={href} target="_blank" rel="noopener noreferrer" aria-label={ar?'تواصل معنا عبر واتساب':'Chat with us on WhatsApp'} title={ar?'تواصل معنا عبر واتساب':'Chat with us on WhatsApp'}><svg viewBox="0 0 32 32" aria-hidden="true"><path fill="currentColor" d="M16 3a12.8 12.8 0 0 0-11 19.4L3.3 29l6.8-1.8A13 13 0 1 0 16 3Zm0 23.6c-1.9 0-3.8-.5-5.4-1.4l-.4-.2-4 1 1.1-3.9-.2-.4A10.7 10.7 0 1 1 16 26.6Zm5.9-8c-.3-.1-1.9-.9-2.2-1-.3-.1-.5-.2-.7.2l-1 1.2c-.2.2-.4.3-.7.1a8.8 8.8 0 0 1-4.3-3.8c-.2-.3 0-.5.1-.6l.5-.6.3-.5c.1-.2 0-.4 0-.6l-1-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.6.1-.9.4-.3.3-1.2 1.2-1.2 2.9 0 1.7 1.2 3.3 1.4 3.5.2.2 2.5 3.8 6.1 5.3 2.6 1.1 3.1.9 3.7.8.6-.1 1.9-.8 2.2-1.6.3-.8.3-1.5.2-1.6-.1-.2-.3-.3-.6-.4Z"/></svg><span>{ar?'تواصل معنا':'Chat with us'}</span></a>;
}
