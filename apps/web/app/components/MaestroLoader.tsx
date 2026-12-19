'use client';
import {useWebsiteLanguage} from './WebsiteLanguage';
import './maestro-loader.css';
export default function MaestroLoader({compact=false}:{compact?:boolean}){const {language}=useWebsiteLanguage();const ar=language==='ar';return <div className={`maestro-loader${compact?' maestro-loader-compact':''}`} role="status" aria-live="polite" aria-label={ar?'جارٍ التحميل':'Loading'}><div className="maestro-loader-glow"/><div className="maestro-loader-content"><img src="/assets/maestro/logo.png" alt="Maestro Rent a Car"/><span className="maestro-loader-track"><i/></span><span className="maestro-loader-label">{ar?'جارٍ التحميل':'LOADING'}</span></div></div>}
