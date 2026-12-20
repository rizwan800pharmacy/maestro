'use client';
import {useEffect,useRef,useState} from 'react';
type Turnstile={render:(element:HTMLElement,options:Record<string,unknown>)=>string;remove:(id:string)=>void};
declare global {interface Window {turnstile?:Turnstile}}
let scriptPromise:Promise<void>|undefined;
function loadScript():Promise<void>{
 if(window.turnstile)return Promise.resolve();
 if(!scriptPromise)scriptPromise=new Promise((resolve,reject)=>{const script=document.createElement('script');script.src='https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';script.async=true;script.onload=()=>resolve();script.onerror=()=>{scriptPromise=undefined;script.remove();reject(Error('Unable to load verification'))};document.head.appendChild(script)});
 return scriptPromise;
}
export default function BookingCaptcha({siteKey,ar,onToken}:{siteKey:string;ar:boolean;onToken:(value:string)=>void}){
 const ref=useRef<HTMLDivElement>(null);const [failed,setFailed]=useState(false);const [attempt,setAttempt]=useState(0);const callback=useRef(onToken);callback.current=onToken;
 useEffect(()=>{let id:string|undefined;let active=true;void loadScript().then(()=>{if(!active||!ref.current||!window.turnstile)return;id=window.turnstile.render(ref.current,{sitekey:siteKey,action:'rental_booking',language:ar?'ar':'en',callback:(token:string)=>callback.current(token),'expired-callback':()=>callback.current(''),'error-callback':()=>{callback.current('');setFailed(true)}})}).catch(()=>{callback.current('');setFailed(true)});return()=>{active=false;callback.current('');if(id)window.turnstile?.remove(id)}},[siteKey,ar,attempt]);
 return <div><div ref={ref} aria-label={ar?'التحقق من أنك إنسان':'Human verification'}/>{failed&&<p role="alert">{ar?'تعذر تحميل التحقق.':'Unable to load verification.'} <button type="button" onClick={()=>{setFailed(false);setAttempt(n=>n+1)}}>{ar?'إعادة المحاولة':'Try again'}</button></p>}</div>;
}
