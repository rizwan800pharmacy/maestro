'use client';
import {useWebsiteLanguage} from './WebsiteLanguage';
import CinematicFooter from './CinematicFooter';
import DriveHeader from './DriveHeader';
import './cinematic-home.css';
import '../maestro.css';
import './drive-inner.css';
export default function MaestroInfo({title,eyebrow,children,heroImage,hideHero=false}:{title:string;eyebrow:string;children:React.ReactNode;heroImage?:string;hideHero?:boolean}){const {language,t}=useWebsiteLanguage();return <div className="maestro-site cinematic-home cinematic-inner drive-inner" lang={language} dir={language==='ar'?'rtl':'ltr'}><DriveHeader/><main><section className={`m-info-hero${hideHero?" m-info-hero-hidden":""}`} style={heroImage?{backgroundImage:`linear-gradient(90deg,#06251ded,#06251d80),url(${JSON.stringify(heroImage)})`}:undefined}><p className="m-eyebrow">{t(eyebrow)}</p><h1>{t(title)}</h1><p>Maestro Rent a Car · Dubai & Abu Dhabi</p></section><section className="m-container m-info-content">{children}</section></main><CinematicFooter/></div>}
