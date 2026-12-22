import {permanentRedirect} from 'next/navigation';
import {seoVehicle} from '../../lib/rentalSeo';
import {vehiclePath} from '../../lib/vehicleUrl';
import VehicleDetail, {type Vehicle} from './VehicleDetail';

export default async function VehiclePage({params,searchParams}:{params:Promise<{id:string}>;searchParams:Promise<Record<string,string|string[]|undefined>>}) {
 const {id}=await params;const vehicle=await seoVehicle(id);
 if(vehicle){const canonical=vehiclePath(vehicle.name,vehicle.public_id,vehicle);if(`/vehicles/${id}`!==canonical){const q=new URLSearchParams();for(const [key,value] of Object.entries(await searchParams)){for(const item of Array.isArray(value)?value:value===undefined?[]:[value])q.append(key,item)}permanentRedirect(canonical+(q.size?`?${q}`:''));}}
 return <VehicleDetail initialVehicle={vehicle as Vehicle|null}/>;
}
