'use client';
import Link from 'next/link';
import {useEffect,useState} from 'react';
import {Menu, X} from 'lucide-react';
import {useWebsiteLanguage,WebsiteLanguageSwitch} from './WebsiteLanguage';
import CustomerAccount from './CustomerAccount';
import MaestroMainNav from './MaestroMainNav';
import CinematicFooter from './CinematicFooter';
import './cinematic-home.css';
import '../maestro.css';
const mainLinks=[['/cars','Our cars'],['/services','Services'],['/offers','Offers'],['/blog','Blog'],['/contact','Contact']];
const footerLinks=[['/','Home'],...mainLinks,['/locations','Locations'],['/gallery','Gallery'],['/about','About'],['/how-it-works','How it works'],['/faq','FAQs']];
export default function MaestroInfo({title,eyebrow,children,heroImage,hideHero=false}:{title:string;eyebrow:string;children:React.ReactNode;heroImage?:string;hideHero?:boolean}){const {language,t}=useWebsiteLanguage();const [open,setOpen]=useState(false);const [hidden,setHidden]=useState(false);useEffect(()=>{let last=window.scrollY;let frame=0;const onScroll=()=>{if(frame)return;frame=requestAnimationFrame(()=>{const current=window.scrollY;const diff=current-last;if(current<120||open)setHidden(false);else if(Math.abs(diff)>24)setHidden(diff>0);if(Math.abs(diff)>24||current<120)last=current;frame=0})};window.addEventListener('scroll',onScroll,{passive:true});if(open)setHidden(false);return()=>{window.removeEventListener('scroll',onScroll);if(frame)cancelAnimationFrame(frame)}},[open]);return <div className="maestro-site cinematic-home cinematic-inner" lang={language} dir={language==='ar'?'rtl':'ltr'}><header className={`m-nav cin-header${hidden&&!open?' cin-header-hidden':''}`}><Link href="/"><img src="/assets/maestro/logo.png" alt="Maestro Rent a Car"/></Link><MaestroMainNav open={open} onNavigate={()=>setOpen(false)}/><div><WebsiteLanguageSwitch/><CustomerAccount/><Link className="cin-header-cta" href="/cars">{t('Find your car')} ↗</Link><button type="button" className="m-mobile" aria-label={language==='ar'?'القائمة':'Menu'} aria-expanded={open} onClick={()=>setOpen(!open)}>{open?<X/>:<Menu/>}</button></div></header><main><section className={`m-info-hero${hideHero?" m-info-hero-hidden":""}`} style={heroImage?{backgroundImage:`linear-gradient(90deg,#06251ded,#06251d80),url(${JSON.stringify(heroImage)})`}:undefined}><p className="m-eyebrow">{t(eyebrow)}</p><h1>{t(title)}</h1><p>Maestro Rent a Car · Dubai & Abu Dhabi</p></section><section className="m-container m-info-content">{children}</section></main><CinematicFooter/></div>}
