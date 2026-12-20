'use client';
import { useEffect, useMemo, useState } from 'react';
import { ArrowUpRight, Sparkles } from 'lucide-react';
import type { Vehicle } from '../HomeClient';
import {useWebsiteLanguage} from './WebsiteLanguage';
const KEY='maestro-vehicle-interests-v1';
type Preference={enabled:boolean;views:{id:string;category:string;brand:string;at:number}[]};
const empty:Preference={enabled:false,views:[]};
function read():Preference { try { const p=JSON.parse(localStorage.getItem(KEY)||'null');return p?.enabled&&Array.isArray(p.views)?{enabled:true,views:p.views.filter((v:{at?:number})=>typeof v.at==='number'&&Date.now()-v.at<90*86400000).slice(-20)}:empty; }catch{return empty;} }
export function rememberVehicle(vehicle:Vehicle){try{const p=read();if(!p.enabled)return;localStorage.setItem(KEY,JSON.stringify({enabled:true,views:[...p.views.filter(v=>v.id!==vehicle.id),{id:vehicle.id,category:vehicle.category,brand:vehicle.brand,at:Date.now()}].slice(-20)}));window.dispatchEvent(new Event('maestro-interests'));}catch{/* Browsing remains available when storage is blocked. */}}
export default function VehicleRecommendations({cars,onSelect}:{cars:Vehicle[];onSelect:(car:Vehicle)=>void}) {
 const {t}=useWebsiteLanguage();
 const [prefs,setPrefs]=useState<Preference>(empty);const [notice,setNotice]=useState('');
 useEffect(()=>{const refresh=()=>setPrefs(read());refresh();window.addEventListener('maestro-interests',refresh);return()=>window.removeEventListener('maestro-interests',refresh)},[]);
 const matches=useMemo(()=>{const last=prefs.views.at(-1);if(!last)return [];return cars.filter(c=>!c.unavailableForDates&&c.id!==last.id&&(c.category===last.category||c.brand===last.brand)).sort((a,b)=>Number(b.brand===last.brand)-Number(a.brand===last.brand)).slice(0,3)},[cars,prefs]);
 function enable(){try{localStorage.setItem(KEY,JSON.stringify({enabled:true,views:[]}));setPrefs({enabled:true,views:[]});setNotice('Open a car to start seeing similar vehicles on this device.')}catch{setNotice('Your browser is blocking local storage.')}}
 function clear(){try{localStorage.removeItem(KEY)}catch{}setPrefs(empty);setNotice('Your saved preferences have been cleared.')}
 return <section className="m-recommendations" aria-label="Vehicle recommendations"><div className="m-recommend-intro"><div><p className="m-eyebrow"><Sparkles size={14}/> {t("MADE FOR YOUR JOURNEY")}</p><h3>{t(prefs.enabled?'Picked for your next drive':'A little more you.')}</h3><p>{t(prefs.enabled?'We use the cars you view on this device to suggest similar available vehicles.':'Let us remember the car types you view on this device and suggest similar vehicles next time.')}</p></div><button type="button" onClick={prefs.enabled?clear:enable}>{t(prefs.enabled?'Clear preferences':'Personalise my suggestions')} <ArrowUpRight size={15}/></button></div>{notice&&<p className="m-recommend-note" role="status">{t(notice)}</p>}{prefs.enabled&&prefs.views.length>0&&!matches.length&&<p className="m-recommend-note">{t("No similar cars are available in the current search. Try another date or category.")}</p>}{matches.length>0&&<div className="m-recommend-grid">{matches.map(car=><button type="button" className="m-recommend-card" key={car.id} onClick={()=>{rememberVehicle(car);onSelect(car)}}><img src={car.image_url} alt=""/><span><small>{t(car.category)} · {t(car.branch)}</small><strong>{car.name}</strong><small>{t("From")} AED {Number(car.daily_rate).toLocaleString('en-AE')} / {t("day")}</small></span><ArrowUpRight size={18}/></button>)}</div>}</section>
}
