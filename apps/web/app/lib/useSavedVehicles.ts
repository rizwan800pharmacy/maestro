'use client';
import {useCallback,useEffect,useState} from 'react';
import {savedVehicleIds,toggleSavedVehicle} from './savedVehicles';
const root='/backend/api/v1/maestro-customer-auth/saved-vehicles';
function token(){try{return JSON.parse(sessionStorage.getItem('maestro-customer-session')||'{}').token as string|undefined}catch{return undefined}}
export function useSavedVehicles(){
 const [ids,setIds]=useState<string[]>([]);const [busy,setBusy]=useState(false);const [error,setError]=useState(false);const [ready,setReady]=useState(false);
 const load=useCallback(async()=>{const t=token();if(!t){setIds(savedVehicleIds());setError(false);setReady(true);return}try{const r=await fetch(root,{headers:{Authorization:`Bearer ${t}`,Accept:'application/json'},cache:'no-store'});if(!r.ok)throw Error();const p=await r.json();setIds((p.data||[]).map((x:{id:string})=>x.id));setError(false)}catch{setError(true)}finally{setReady(true)}},[]);
 useEffect(()=>{void load();const refresh=()=>void load();window.addEventListener('maestro-saved-vehicles',refresh);return()=>window.removeEventListener('maestro-saved-vehicles',refresh)},[load]);
 async function toggle(id:string){if(busy||!ready)return;const t=token();if(!t){setIds(toggleSavedVehicle(id));return}setBusy(true);setError(false);try{const r=await fetch(`${root}/${encodeURIComponent(id)}`,{method:ids.includes(id)?'DELETE':'PUT',headers:{Authorization:`Bearer ${t}`,Accept:'application/json'}});if(!r.ok)throw Error();await load();window.dispatchEvent(new Event('maestro-saved-vehicles'))}catch{setError(true)}finally{setBusy(false)}}
 return {ids,busy,error,ready,toggle};
}
