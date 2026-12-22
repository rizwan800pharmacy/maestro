'use client';
import {useEffect,useMemo,useRef,useState} from 'react';
import {ChevronLeft,ChevronRight,Images,Play,Maximize2,X} from 'lucide-react';
type Props={name:string;image:string;images?:string[]|null;video?:string|null;ar?:boolean};
export default function VehicleGallery({name,image,images,video,ar=false}:Props){
 const photos=useMemo(()=>Array.from(new Set([image,...(images||[])].filter(Boolean))),[image,images]);
 const [layout,setLayout]=useState<'below'|'side'>('below');const [active,setActive]=useState(0);const dialog=useRef<HTMLDialogElement>(null);const total=photos.length+(video?1:0);const isVideo=Boolean(video)&&active===photos.length;
 useEffect(()=>setActive(0),[name,image]);
 useEffect(()=>{const controller=new AbortController();fetch('/backend/api/v1/public/vehicle-gallery-layout',{signal:controller.signal,cache:'no-store'}).then(r=>r.ok?r.json():null).then(p=>{if(p?.data?.layout==='side'||p?.data?.layout==='below')setLayout(p.data.layout)}).catch(()=>{});return()=>controller.abort()},[]);
 function move(step:number){setActive(current=>(current+step+total)%total)}
 return <section className={`m-gallery-view m-gallery-${layout}${total>1?' has-thumbnails':''}`} aria-label={ar?`معرض صور ${name}`:`${name} gallery`}>
  <div className="m-gallery-stage">
   {isVideo?<video key={video} className="m-gallery-main" controls playsInline preload="metadata" src={video||undefined} aria-label={ar?`فيديو ${name}`:`${name} video`}/>:<img className="m-gallery-main" src={photos[active]||image} alt={ar?`${name} - صورة ${active+1}`:`${name} - photo ${active+1}`}/>}
   {!isVideo&&<button type="button" className="m-gallery-expand" onClick={()=>dialog.current?.showModal()} aria-label={ar?'تكبير الصورة':'Enlarge image'}><Maximize2 size={19}/></button>}
   <span className="m-gallery-counter"><Images size={15}/><span dir="ltr">{String(active+1).padStart(2,'0')} / {String(total).padStart(2,'0')}</span></span>
   {total>1&&<div className="m-gallery-controls"><button type="button" onClick={()=>move(-1)} aria-label={ar?'الصورة السابقة':'Previous image'}><ChevronLeft size={20}/></button><button type="button" onClick={()=>move(1)} aria-label={ar?'الصورة التالية':'Next image'}><ChevronRight size={20}/></button></div>}
  </div>
  {total>1&&<div className="m-gallery-thumbs" role="group" aria-label={ar?'صور وفيديو السيارة':'Vehicle photos and video'}>{photos.map((src,i)=><button type="button" className={active===i?'active':''} key={src} aria-label={ar?`الصورة ${i+1}`:`Photo ${i+1}`} aria-pressed={active===i} onClick={()=>setActive(i)}><img src={src} alt=""/></button>)}{video&&<button type="button" className={`m-gallery-video-thumb${isVideo?' active':''}`} onClick={()=>setActive(photos.length)} aria-label={ar?'عرض الفيديو':'Show video'} aria-pressed={isVideo}><img src={photos[0]||image} alt=""/><span className="m-gallery-video-badge"><Play size={18} fill="currentColor"/>{ar?'فيديو':'Video'}</span></button>}</div>}
  <dialog ref={dialog} className="m-gallery-lightbox" aria-label={ar?`صور ${name}`:`${name} photos`} onClick={e=>{if(e.target===e.currentTarget)dialog.current?.close()}}>
   <button type="button" className="m-lightbox-close" aria-label={ar?'إغلاق':'Close'} onClick={()=>dialog.current?.close()}><X/></button>
   <img src={photos[Math.min(active,photos.length-1)]||image} alt={ar?`${name} - صورة ${Math.min(active,photos.length-1)+1}`:`${name} - photo ${Math.min(active,photos.length-1)+1}`}/>
   {photos.length>1&&<div className="m-lightbox-controls"><button type="button" aria-label={ar?'الصورة السابقة':'Previous photo'} onClick={()=>setActive(i=>(Math.min(i,photos.length-1)-1+photos.length)%photos.length)}><ChevronLeft/></button><span dir="ltr">{Math.min(active,photos.length-1)+1} / {photos.length}</span><button type="button" aria-label={ar?'الصورة التالية':'Next photo'} onClick={()=>setActive(i=>(Math.min(i,photos.length-1)+1)%photos.length)}><ChevronRight/></button></div>}
  </dialog>
 </section>
}
