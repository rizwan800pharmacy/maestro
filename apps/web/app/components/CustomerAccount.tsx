'use client';
import Link from 'next/link';
import {usePathname} from 'next/navigation';
import {useEffect,useState} from 'react';
import {AlertCircle,UserRound} from 'lucide-react';
import {useWebsiteLanguage} from './WebsiteLanguage';

export default function CustomerAccount(){
 const {language}=useWebsiteLanguage();const ar=language==='ar';const pathname=usePathname();const [signedIn,setSignedIn]=useState(false);
 useEffect(()=>{let token='';try{token=JSON.parse(sessionStorage.getItem('maestro-customer-session')||'{}').token||''}catch{}if(!token){setSignedIn(false);return}const controller=new AbortController();fetch('/backend/api/v1/maestro-customer-auth/me',{headers:{Authorization:`Bearer ${token}`,Accept:'application/json'},signal:controller.signal}).then(r=>setSignedIn(r.ok)).catch(()=>{});return()=>controller.abort()},[pathname]);
 return <Link href={signedIn?'/customer-account?section=documents':'/customer-login'} className="m-account-button" aria-label={signedIn?(ar?'حسابي، التحقق من المستندات معلق':'My account, document verification pending'):(ar?'تسجيل الدخول إلى حسابي':'Sign in to my account')}><UserRound size={19}/><span>{ar?'حسابي':'My account'}</span>{signedIn&&<AlertCircle size={17} color="#e6bc68" aria-hidden="true"/>}</Link>;
}
