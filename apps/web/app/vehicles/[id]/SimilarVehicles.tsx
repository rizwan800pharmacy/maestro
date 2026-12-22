'use client';
import {vehiclePath} from '../../lib/vehicleUrl';
import {useEffect,useState} from 'react';
import Link from 'next/link';
import {ArrowUpRight,MapPin,Users} from 'lucide-react';

type Car={id:string;name:string;brand:string;year?:number|null;body_style?:string|null;category:string;branch:string;seats:number;daily_rate:string;image_url:string;listing_image_url?:string|null;status?:string};
type Result={vehicleId:string;dateQuery:string;cars:Car[];availableIds:Set<string>|null};

export default function SimilarVehicles({id,brand,category,ar,dateQuery}:{id:string;brand:string;category:string;ar:boolean;dateQuery:string}){
 const [result,setResult]=useState<Result|null>(null);
 useEffect(()=>{
  const controller=new AbortController();
  async function load(){
   try{
    const [catalogue,availability]=await Promise.all([
     fetch('/backend/api/v1/rental/vehicles',{signal:controller.signal,cache:'no-store'}),
     dateQuery?fetch(`/backend/api/v1/rental/vehicles${dateQuery}`,{signal:controller.signal,cache:'no-store'}).catch(()=>null):Promise.resolve(null),
    ]);
    if(!catalogue.ok)throw new Error('Catalogue unavailable');
    const list=((await catalogue.json()).data||[]) as Car[];
    let availableIds:Set<string>|null=null;
    if(availability?.ok){const payload=await availability.json();availableIds=new Set<string>(((payload.data||[]) as Car[]).map(car=>car.id))}
    if(controller.signal.aborted)return;
    const cars=list.filter(car=>car.id!==id&&(car.category===category||car.brand===brand)).sort((a,b)=>{
     const availableFirst=availableIds?Number(availableIds.has(b.id))-Number(availableIds.has(a.id)):0;
     return availableFirst||Number(b.brand===brand)-Number(a.brand===brand);
    }).slice(0,4);
    setResult({vehicleId:id,dateQuery,cars,availableIds});
   }catch{if(!controller.signal.aborted)setResult({vehicleId:id,dateQuery,cars:[],availableIds:null})}
  }
  void load();return()=>controller.abort();
 },[id,brand,category,dateQuery]);
 if(!result||result.vehicleId!==id||result.dateQuery!==dateQuery||!result.cars.length)return null;
 return <section className="m-similar-section"><div className="m-similar-head"><div><p className="m-eyebrow">{ar?'اكتشف المزيد':'CONTINUE EXPLORING'}</p><h2>{ar?'سيارات مشابهة قد تعجبك':'Similar cars you may like'}</h2></div><Link href={`/cars${dateQuery}`}>{ar?'عرض جميع السيارات':'View all cars'} ↗</Link></div><div className="m-similar-grid">{result.cars.map(car=>{
  const available=result.availableIds?.has(car.id);
  return <Link href={`${vehiclePath(car.name,car.id,car)}${dateQuery}`} className="m-similar-card" key={car.id}><div><img src={car.listing_image_url||car.image_url} alt={car.name}/><span><ArrowUpRight size={17}/></span></div><section><small><MapPin size={13}/>{car.branch} · <Users size={13}/>{car.seats}</small><h3>{car.name}</h3>{dateQuery&&<p className={`m-similar-availability ${available?'is-available':''}`}>{result.availableIds?(available?(ar?'متاحة للتواريخ المحددة':'Available for selected dates'):(ar?'غير متاحة لهذه التواريخ':'Unavailable for these dates')):(ar?'تعذر التحقق من التوافر':'Availability could not be checked')}</p>}<p>{ar?'من':'From'} <b>AED {Number(car.daily_rate).toLocaleString('en-AE')}</b> / {ar?'يوم':'day'}</p></section></Link>
 })}</div>{dateQuery&&<p className="m-similar-note">{ar?'تخضع الأسعار والتوافر لإعادة التحقق عند إرسال الطلب.':'Availability and rates are checked again when you request a car.'}</p>}</section>
}
