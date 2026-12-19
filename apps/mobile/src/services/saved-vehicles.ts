import * as SecureStore from 'expo-secure-store';
import {Platform} from 'react-native';
const key='maestro_saved_vehicles_v1';
export async function savedVehicles():Promise<string[]>{try{const value=Platform.OS==='web'?globalThis.localStorage?.getItem(key):await SecureStore.getItemAsync(key);const ids=JSON.parse(value||'[]');return Array.isArray(ids)?ids.filter((id):id is string=>typeof id==='string').slice(0,100):[]}catch{return []}}
export async function toggleSavedVehicle(id:string):Promise<string[]>{const ids=await savedVehicles();const updated=ids.includes(id)?ids.filter(value=>value!==id):[...ids,id].slice(-100);if(Platform.OS==='web')globalThis.localStorage?.setItem(key,JSON.stringify(updated));else await SecureStore.setItemAsync(key,JSON.stringify(updated));return updated}
