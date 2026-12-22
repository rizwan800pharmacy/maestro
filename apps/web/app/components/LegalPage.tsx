'use client';
import {useEffect,useState} from 'react';
import Link from 'next/link';
import MaestroInfo from './MaestroInfo';
import {useWebsiteLanguage} from './WebsiteLanguage';
type Pages={privacy:{en:string;ar:string};terms:{en:string;ar:string}};
export default function LegalPage({kind}:{kind:'privacy'|'terms'}){
 const {language}=useWebsiteLanguage();const ar=language==='ar';const [pages,setPages]=useState<Pages|null>(null);const [failed,setFailed]=useState(false);
 useEffect(()=>{const c=new AbortController();fetch('/backend/api/v1/public/legal-pages',{cache:'no-store',signal:c.signal}).then(async r=>{if(!r.ok)throw Error();return r.json()}).then(p=>setPages(p.data)).catch(()=>{if(!c.signal.aborted)setFailed(true)});return()=>c.abort()},[]);
 const title=kind==='privacy'?(ar?'سياسة الخصوصية':'Privacy policy'):(ar?'الشروط والأحكام':'Terms and conditions');const text=pages?.[kind]?.[ar?'ar':'en'];
 return <MaestroInfo title={title} eyebrow={ar?'معلومات مهمة':'IMPORTANT INFORMATION'}><div className="m-legal-content">{!text&&!failed&&<p role="status">{ar?'جارٍ التحميل…':'Loading…'}</p>}{failed&&<p role="alert">{ar?'تعذر تحميل الصفحة. يرجى المحاولة مجدداً أو التواصل معنا.':'Unable to load this page. Please try again or contact us.'}</p>}{text&&text.split(/\n+/).map((line,i)=>line.trim().startsWith('## ')?<h2 key={i}>{line.trim().slice(3)}</h2>:line.trim()?<p key={i}>{line}</p>:null)}<Link href="/contact" className="m-inline-action">{ar?'تواصل مع فريقنا':'Contact our team'} ↗</Link></div></MaestroInfo>;
}
