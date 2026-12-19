'use client';
import Link from 'next/link';
import {usePathname} from 'next/navigation';
import {BookOpen,CarFront,MessageCircle,Tag,Wrench} from 'lucide-react';
import {useWebsiteLanguage} from './WebsiteLanguage';
const links=[{href:'/cars',label:'Our cars',Icon:CarFront},{href:'/services',label:'Services',Icon:Wrench},{href:'/offers',label:'Offers',Icon:Tag},{href:'/blog',label:'Blog',Icon:BookOpen},{href:'/contact',label:'Contact',Icon:MessageCircle}];
export default function MaestroMainNav({open=false,onNavigate}:{open?:boolean;onNavigate?:()=>void}){
 const pathname=usePathname();const {language,t}=useWebsiteLanguage();
 return <nav className={`m-info-nav m-main-navigation${open?' open':''}`} aria-label={language==='ar'?'القائمة الرئيسية':'Main navigation'}>{links.map(({href,label,Icon})=>{const active=pathname===href||pathname.startsWith(`${href}/`)||(href==='/cars'&&pathname.startsWith('/vehicles/'));return <Link key={href} href={href} aria-current={active?'page':undefined} className={active?'active':''} onClick={onNavigate}><Icon size={17} strokeWidth={1.7} aria-hidden="true"/><span>{t(label)}</span></Link>})}</nav>;
}
