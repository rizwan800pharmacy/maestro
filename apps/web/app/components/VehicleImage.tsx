'use client';
import {useState} from 'react';
import {CarFront} from 'lucide-react';
import styles from './vehicle-image.module.css';

export default function VehicleImage({src,alt,ar=false}:{src:string|null|undefined;alt:string;ar?:boolean}){
 const [result,setResult]=useState<{src:string|null|undefined;state:'loaded'|'error'}|null>(null);
 const state=!src?'error':result?.src===src?result.state:'loading';
 return <div className={styles.frame} aria-busy={state==='loading'}>
  {state==='loading'&&<div className={styles.placeholder} role="status"><CarFront size={30} aria-hidden="true"/><small>{ar?'جارٍ تحميل الصورة':'Loading image'}</small></div>}
  {state==='error'&&<div className={styles.unavailable} role="img" aria-label={ar?'الصورة غير متاحة':'Image unavailable'}><CarFront size={30} aria-hidden="true"/><small>{ar?'الصورة غير متاحة':'Image unavailable'}</small></div>}
  {src&&state!=='error'&&<img className={`${styles.image} ${state==='loaded'?styles.loaded:''}`} src={src} alt={alt} loading="lazy" decoding="async" onLoad={()=>setResult({src,state:'loaded'})} onError={()=>setResult({src,state:'error'})}/>}
 </div>;
}
