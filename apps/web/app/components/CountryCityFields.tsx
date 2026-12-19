'use client';
import { useEffect, useMemo, useState } from 'react';

type Option={key:string;label:string};
type Options=Record<string,Option[]>;
const fallback:Options={country:[{key:'ae',label:'United Arab Emirates'},{key:'sa',label:'Saudi Arabia'},{key:'om',label:'Oman'},{key:'bh',label:'Bahrain'},{key:'qa',label:'Qatar'},{key:'kw',label:'Kuwait'}],city:[{key:'ae__dubai',label:'Dubai'},{key:'ae__abu_dhabi',label:'Abu Dhabi'},{key:'sa__riyadh',label:'Riyadh'},{key:'om__muscat',label:'Muscat'},{key:'bh__manama',label:'Manama'},{key:'qa__doha',label:'Doha'},{key:'kw__kuwait_city',label:'Kuwait City'}]};

export function CountryCityFields({options,defaultCountry='AE',defaultCity='',className}:{options?:Options;defaultCountry?:string;defaultCity?:string;className?:string}){
 const[data,setData]=useState(options??fallback),[country,setCountry]=useState(defaultCountry.toLowerCase());
 useEffect(()=>{if(options){setData(options);return}fetch('/backend/api/v1/warehouse-options',{headers:{Accept:'application/json'}}).then(r=>r.json()).then(p=>setData(p.data??fallback)).catch(()=>setData(fallback))},[options]);
 const cities=useMemo(()=>(data.city??[]).filter(option=>option.key.startsWith(`${country}__`)),[country,data.city]);
 return <div className={className??'geography-fields'}><label>Country<select name="country" value={country.toUpperCase()} onChange={event=>setCountry(event.target.value.toLowerCase())} required>{(data.country??fallback.country).map(option=><option key={option.key} value={option.key.toUpperCase()}>{option.label}</option>)}</select></label><label>City<select name="city" defaultValue={defaultCity} key={`${country}-${defaultCity}`} required><option value="">Select city</option>{cities.map(option=><option key={option.key} value={option.label}>{option.label}</option>)}</select></label></div>;
}
