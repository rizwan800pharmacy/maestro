'use client';
import {useEffect,useState} from 'react';
export type RentalLocation={public_id:string;name:string;name_ar:string|null};
export function useRentalLocations(){
 const [locations,setLocations]=useState<RentalLocation[]>([]);
 useEffect(()=>{const controller=new AbortController();fetch('/backend/api/v1/rental/locations',{signal:controller.signal}).then(r=>{if(!r.ok)throw Error();return r.json()}).then(p=>setLocations(p.data||[])).catch(()=>{});return()=>controller.abort()},[]);
 return locations;
}
