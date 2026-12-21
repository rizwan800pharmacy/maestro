'use client';
import {useCallback,useEffect,useState,type FormEvent} from 'react';
import BackofficeNav from '../../components/BackofficeNav';
import LocationFees from './LocationFees';
import DeliveryFees from './DeliveryFees';
import VatSettings from './VatSettings';
import RentalExtras from './RentalExtras';
import UnavailableSettings from './UnavailableSettings';
import '../../maestro.css';
import '../operations.css';
type Location={public_id:string;name:string;name_ar:string|null;active:boolean};
type Session={token:string;organization:{id:string}};
export default function Locations(){
 const [session,setSession]=useState<Session|null>(null);const [locations,setLocations]=useState<Location[]>([]);const [name,setName]=useState('');const [arabic,setArabic]=useState('');const [message,setMessage]=useState('');const [busy,setBusy]=useState(false);
 useEffect(()=>{try{const s=sessionStorage.getItem('maestro-session');if(s)setSession(JSON.parse(s));else location.assign('/operations')}catch{location.assign('/operations')}},[]);
 const request=useCallback(async(path:string,method='GET',body?:unknown)=>{if(!session)throw Error('Please sign in.');const response=await fetch(`/backend/api/v1/rental/admin/locations${path}`,{method,headers:{Accept:'application/json','Content-Type':'application/json',Authorization:`Bearer ${session.token}`,'X-Organization-ID':session.organization.id},body:body?JSON.stringify(body):undefined});const result=await response.json();if(!response.ok)throw Error(Object.values(result.errors||{}).flat().join(' ')||result.message||'Request failed');return result},[session]);
 const load=useCallback(()=>request('').then(r=>setLocations(r.data)).catch(e=>setMessage(e.message)),[request]);
 useEffect(()=>{if(session)void load()},[session,load]);
 async function add(e:FormEvent){e.preventDefault();setBusy(true);setMessage('');try{await request('','POST',{name,name_ar:arabic||null});setName('');setArabic('');await load();setMessage('Location added. Assign vehicles to this location in Fleet.')}catch(e){setMessage(e instanceof Error?e.message:'Could not add location')}finally{setBusy(false)}}
 async function toggle(item:Location){setBusy(true);setMessage('');try{await request('/'+item.public_id,'PATCH',{active:!item.active,name_ar:item.name_ar});await load();setMessage('Location updated.')}catch(e){setMessage(e instanceof Error?e.message:'Could not update location')}finally{setBusy(false)}}
 return <div className="maestro-site mo-app"><BackofficeNav/><section className="mo-main"><header><span>Maestro / Back office / <b>Locations</b></span></header><main className="mo-body"><div className="mo-heading"><div><p className="m-eyebrow">RENTAL OPERATIONS</p><h1>Rental locations</h1><p>Manage the branches customers can choose when searching for vehicles.</p></div></div>{message&&<p role="status">{message}</p>}<section className="mo-panel"><div className="mo-panel-head"><div><h2>Add a location</h2><p>Location names identify existing vehicle assignments and cannot be renamed after creation.</p></div></div><form className="mo-form" onSubmit={add}><label>Location name (English)<input required maxLength={80} value={name} onChange={e=>setName(e.target.value)} /></label><label>Location name (Arabic)<input dir="auto" maxLength={120} value={arabic} onChange={e=>setArabic(e.target.value)} /></label><button className="m-btn" disabled={busy}>Add location</button></form></section><section className="mo-panel" style={{marginTop:24}}><div className="mo-panel-head"><h2>Locations</h2></div>{locations.map(item=><div className="mo-activity" key={item.public_id}><div style={{flex:1}}><b>{item.name}</b><p dir="auto">{item.name_ar||'Arabic name not provided'}</p></div><span className={`mo-status ${item.active?'active':'cancelled'}`}>{item.active?'Active':'Inactive'}</span><button className="mo-refresh" disabled={busy} onClick={()=>void toggle(item)}>{item.active?'Deactivate':'Activate'}</button></div>)}</section>{session&&<><LocationFees locations={locations} session={session}/><DeliveryFees locations={locations} session={session}/><VatSettings session={session}/><RentalExtras session={session}/><UnavailableSettings session={session}/></>}<p className="mo-helper">Move assigned vehicles before deactivating a location. Vehicle transfers and future return locations require staff confirmation.</p></main></section></div>;
}
