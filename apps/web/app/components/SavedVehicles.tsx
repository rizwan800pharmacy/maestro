'use client';
import {vehiclePath} from '../lib/vehicleUrl';
import {useCallback,useEffect,useState} from 'react';
import Link from 'next/link';
import {Heart} from 'lucide-react';
import {savedVehicleIds,toggleSavedVehicle} from '../lib/savedVehicles';
type Car={id:string;name:string;branch:string;daily_rate:string;image_url:string};
export default function SavedVehicles({ar}:{ar:boolean}){
 const [ids,setIds]=useState<string[]>([]);const [cars,setCars]=useState<Car[]>([]);const [busy,setBusy]=useState(false);const [error,setError]=useState(false);
 const sync=useCallback(()=>setIds(savedVehicleIds()),[]);
 useEffect(()=>{sync();window.addEventListener('maestro-saved-vehicles',sync);return()=>window.removeEventListener('maestro-saved-vehicles',sync)},[sync]);
 useEffect(()=>{if(!ids.length){setCars([]);setBusy(false);return}const c=new AbortController();setBusy(true);setError(false);const chunks=Array.from({length:Math.ceil(ids.length/18)},(_,i)=>ids.slice(i*18,i*18+18));Promise.all(chunks.map(async chunk=>{const q=new URLSearchParams({ids:chunk.join(',')});const r=await fetch(`/backend/api/v1/rental/vehicles?${q}`,{signal:c.signal});if(!r.ok)throw Error();const p=await r.json();return p.data||[]})).then(groups=>setCars(groups.flat())).catch(e=>{if(e.name!=='AbortError')setError(true)}).finally(()=>{if(!c.signal.aborted)setBusy(false)});return()=>c.abort()},[ids]);
 return <div className="m-saved-list"><p>{ar?'السيارات المحفوظة على هذا الجهاز فقط.':'Saved on this device only.'}</p>{busy&&<p role="status">{ar?'جارٍ التحميل...':'Loading...'}</p>}{error&&<p role="alert">{ar?'تعذر تحميل السيارات المحفوظة.':'Unable to load saved vehicles.'}</p>}{!busy&&!error&&!ids.length&&<p>{ar?'لم تحفظ أي سيارات بعد.':'You haven’t saved any vehicles yet.'}</p>}{!busy&&!error&&ids.length>cars.length&&<p>{ar?'قد لا تكون بعض السيارات المحفوظة متاحة حالياً.':'Some saved vehicles may no longer be available.'}</p>}{cars.map(car=><article className="m-saved-car" key={car.id}><Link href={`${vehiclePath(car.name,car.id)}`}><img src={car.image_url} alt=""/><span><b>{car.name}</b><small>{car.branch} · AED {Number(car.daily_rate).toLocaleString('en-AE')} / {ar?'يوم':'day'}</small></span></Link><button type="button" onClick={()=>toggleSavedVehicle(car.id)} aria-label={ar?'إزالة من المفضلة':`Remove ${car.name} from saved vehicles`}><Heart fill="currentColor" size={18}/></button></article>)}<Link href="/cars" className="m-outline">{ar?'تصفح السيارات':'Explore vehicles'} ↗</Link></div>
}
