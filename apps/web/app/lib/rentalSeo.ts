import 'server-only';
import {vehicleId} from './vehicleUrl';

export type SeoVehicle = {public_id:string;name:string;brand:string;category:string;branch:string;year:number|null;body_style?:string|null;image_url?:string;daily_rate?:string|number;description?:string};
const api=()=> (process.env.CMS_API_URL || 'http://127.0.0.1:8000').replace(/\/$/,'');
export async function seoVehicles():Promise<SeoVehicle[]> {
 try { const r=await fetch(`${api()}/api/v1/rental/vehicles`,{next:{revalidate:300}}); if(!r.ok)return []; const json=await r.json(); return Array.isArray(json.data)?json.data:[]; } catch {return []}
}
export async function seoVehicle(id:string):Promise<SeoVehicle|null> {
 const publicId=vehicleId(id);if(!publicId)return null;
 try {const r=await fetch(`${api()}/api/v1/rental/vehicles/${encodeURIComponent(publicId)}`,{next:{revalidate:300}}); if(!r.ok)return null;return (await r.json()).data||null;}catch{return null}
}
