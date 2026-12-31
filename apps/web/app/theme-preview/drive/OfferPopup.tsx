'use client';
import {useEffect,useRef} from 'react';
import Link from 'next/link';
import {ArrowUpRight,X} from 'lucide-react';
import {vehiclePath} from '../../lib/vehicleUrl';
import styles from './offer-popup.module.css';
type Deal={car:{id:string;name:string;image_url:string|null};option:{days:number;pickup_date:string;return_date:string;total_amount:number;saving:number;rate_period:string}};
const storageKey='maestro-drive-offer-popup-last-shown';
export default function OfferPopup({deal,ar}:{deal:Deal|undefined;ar:boolean}){
 const dialog=useRef<HTMLDialogElement>(null);
 useEffect(()=>{if(!deal)return;try{const previous=Number(localStorage.getItem(storageKey)||0);if(Date.now()-previous<24*60*60*1000)return}catch{return}const timer=window.setTimeout(()=>{const el=dialog.current;if(!el||el.open)return;el.showModal();try{localStorage.setItem(storageKey,String(Date.now()))}catch{/* The popup is already open for this visit. */}},8000);return()=>window.clearTimeout(timer)},[deal?.car.id,deal?.option.days]);
 if(!deal)return null;
 const {car,option}=deal;
 const href=`${vehiclePath(car.name,car.id)}?${new URLSearchParams({pickup_date:option.pickup_date,return_date:option.return_date,rate_period:option.rate_period})}`;
 const period=option.days===1?(ar?'يوم واحد':'1 day'):option.days===7?(ar?'أسبوع':'1 week'):(ar?'30 يوماً':'30 days');
 return <dialog ref={dialog} className={styles.dialog} aria-labelledby="offer-popup-title" aria-describedby="offer-popup-description" dir={ar?'rtl':'ltr'} onClick={e=>{if(e.target===e.currentTarget)e.currentTarget.close()}}><div className={styles.layout}><button type="button" className={styles.close} aria-label={ar?'إغلاق العرض':'Close offer'} onClick={()=>dialog.current?.close()}><X size={20}/></button><div className={styles.visual}>{car.image_url&&<img src={car.image_url} alt=""/>}<span>MAESTRO / {ar?'عرض مميز':'SPECIAL OFFER'}</span></div><div className={styles.body}><div className={styles.eyebrow}>✳ {ar?'عرض لرحلتك القادمة':'A LITTLE SOMETHING FOR YOUR NEXT DRIVE'}</div><h2 id="offer-popup-title">{ar?'رحلة أفضل.':'MORE DRIVE.'}<br/><em>{ar?'وتوفير أكثر.':'MORE SAVINGS.'}</em></h2><p id="offer-popup-description">{ar?'وفر':'Save'} <strong>AED {Number(option.saving).toLocaleString('en-AE',{maximumFractionDigits:2})}</strong> · {car.name}</p><p className={styles.detail}>{period} · {option.pickup_date} → {option.return_date}<br/>{ar?'الإجمالي':'Total'} AED {Number(option.total_amount).toFixed(2)} · {ar?'التأمين منفصل':'Deposit separate'}</p><Link className={styles.cta} href={href} onClick={()=>dialog.current?.close()}>{ar?'اكتشف العرض':'EXPLORE THE OFFER'} <span><ArrowUpRight size={19}/></span></Link><small>{ar?'يخضع العرض للتوافر والشروط.':'Subject to availability and terms.'}</small></div></div></dialog>
}
