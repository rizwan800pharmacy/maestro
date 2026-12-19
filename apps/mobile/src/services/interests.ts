import * as SecureStore from 'expo-secure-store';
import { Platform } from 'react-native';
import type { Vehicle } from './maestro';
const KEY='maestro_vehicle_interests_v1';
export type Interests={enabled:boolean;views:{id:string;category:string;brand:string;at:number}[]};
const empty:Interests={enabled:false,views:[]};
async function readValue(){return Platform.OS==='web'?globalThis.localStorage?.getItem(KEY):SecureStore.getItemAsync(KEY)}
async function writeValue(value:string){if(Platform.OS==='web')globalThis.localStorage?.setItem(KEY,value);else await SecureStore.setItemAsync(KEY,value)}
export async function readInterests():Promise<Interests>{try{const data=JSON.parse((await readValue())||'null');return data?.enabled&&Array.isArray(data.views)?{enabled:true,views:data.views.filter((v:{at?:number})=>typeof v.at==='number'&&Date.now()-v.at<90*86400000).slice(-20)}:empty}catch{return empty}}
export async function enableInterests(){await writeValue(JSON.stringify({enabled:true,views:[]}))}
export async function clearInterests(){if(Platform.OS==='web')globalThis.localStorage?.removeItem(KEY);else await SecureStore.deleteItemAsync(KEY)}
export async function rememberVehicle(car:Vehicle){const p=await readInterests();if(!p.enabled)return;const id=car.public_id||car.id;await writeValue(JSON.stringify({enabled:true,views:[...p.views.filter(v=>v.id!==id),{id,category:car.category,brand:car.brand,at:Date.now()}].slice(-20)}))}
