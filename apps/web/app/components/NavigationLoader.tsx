'use client';
import {useEffect,useRef,useState} from 'react';
import {usePathname} from 'next/navigation';
import MaestroLoader from './MaestroLoader';
export default function NavigationLoader(){
 const pathname=usePathname();const [visible,setVisible]=useState(false);const timer=useRef<ReturnType<typeof setTimeout>|null>(null);const destination=useRef('');
 useEffect(()=>{setVisible(false);destination.current='';if(timer.current)clearTimeout(timer.current)},[pathname]);
 useEffect(()=>{function stop(){setVisible(false);destination.current='';if(timer.current)clearTimeout(timer.current)}function click(event:MouseEvent){if(event.defaultPrevented||event.button!==0||event.metaKey||event.ctrlKey||event.shiftKey||event.altKey)return;const anchor=(event.target as Element|null)?.closest('a');if(!anchor||anchor.target&&anchor.target!=='_self'||anchor.hasAttribute('download'))return;let next:URL;try{next=new URL(anchor.href,location.href)}catch{return}if(next.origin!==location.origin||next.pathname===location.pathname||!/^https?:$/.test(next.protocol))return;destination.current=next.pathname;setVisible(true);if(timer.current)clearTimeout(timer.current);timer.current=setTimeout(stop,8000)}document.addEventListener('click',click,true);window.addEventListener('pageshow',stop);window.addEventListener('popstate',stop);return()=>{document.removeEventListener('click',click,true);window.removeEventListener('pageshow',stop);window.removeEventListener('popstate',stop);if(timer.current)clearTimeout(timer.current)}},[]);
 return visible?<MaestroLoader/>:null;
}
