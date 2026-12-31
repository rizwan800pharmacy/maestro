'use client';
import {useState} from 'react';
import Link from 'next/link';
import {ArrowUpRight,Menu,X} from 'lucide-react';
import {useWebsiteLanguage} from './WebsiteLanguage';
import s from '../theme-preview/drive/drive.module.css';
export default function DriveHeader(){
 const {language,setLanguage}=useWebsiteLanguage();const ar=language==='ar';const [open,setOpen]=useState(false);
 const nav=[['Our cars','سياراتنا','/cars'],['Services','خدماتنا','/services'],['Offers','العروض','/offers'],['Journal','المدونة','/blog'],['Contact','تواصل معنا','/contact']];
 return <><header className={s.header}><Link href="/" className={s.brand} aria-label="Maestro Rent a Car"><span className={s.mark}><img src="/assets/maestro/logo.png" alt=""/></span><span><strong>MAESTRO</strong><small>RENT A CAR</small></span></Link><nav className={s.nav} aria-label={ar?'القائمة الرئيسية':'Main navigation'}>{nav.map((n,i)=><Link key={n[2]} href={n[2]}><small>0{i+1}</small>{ar?n[1]:n[0]}</Link>)}</nav><div className={s.headActions}><button type="button" onClick={()=>setLanguage(ar?'en':'ar')} className={s.language} aria-label={ar?'Switch to English':'التبديل إلى العربية'}>{ar?'EN':'عربي'}</button><Link href="/customer-account" className={s.account}>{ar?'حسابي':'My account'}</Link><Link className={s.headCta} href="/cars">{ar?'اختر سيارتك':'Find your car'} <ArrowUpRight size={17}/></Link><button type="button" className={s.menuToggle} onClick={()=>setOpen(!open)} aria-expanded={open} aria-label={open?(ar?'إغلاق القائمة':'Close menu'):(ar?'فتح القائمة':'Open menu')}>{open?<X/>:<Menu/>}</button></div></header>{open&&<nav className={s.mobileNav} aria-label={ar?'قائمة الهاتف':'Mobile navigation'}><div className={s.mobileIntro}>{ar?'اكتشف مايسترو':'EXPLORE MAESTRO'}<span>✳</span></div>{nav.map((n,i)=><Link onClick={()=>setOpen(false)} key={n[2]} href={n[2]}><small>0{i+1}</small><span>{ar?n[1]:n[0]}</span><ArrowUpRight size={20}/></Link>)}<Link href="/customer-account"><small>06</small><span>{ar?'حسابي':'My account'}</span><ArrowUpRight size={20}/></Link><div className={s.mobileFooter}>DUBAI <span>✳</span> ABU DHABI</div></nav>}</>
}
