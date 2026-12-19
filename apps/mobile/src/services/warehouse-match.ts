import {Warehouse} from './catalog';

export type WarehouseRequirements={query?:string;storageType?:string;operationType?:string;quantity?:number;services?:string[];security?:string[];certifications?:string[]};
export type MatchBreakdown={score:number;matched:number;total:number;missingServices:string[];missingSecurity:string[];missingCertifications:string[]};

const normal=(value:string)=>value.trim().toLocaleLowerCase().replaceAll('_',' ');
const missing=(available:string[]|null|undefined,required:string[]|undefined)=>{const present=new Set((available??[]).map(normal));return(required??[]).filter(value=>!present.has(normal(value)))};

export function warehouseMatch(item:Warehouse,requirements:WarehouseRequirements={}):MatchBreakdown{
  const checks:boolean[]=[];const query=normal(requirements.query??'');
  if(query){const text=normal([item.name,item.reference,item.address,item.city,item.emirate,item.country].filter(Boolean).join(' '));checks.push(text.includes(query))}
  if(requirements.storageType)checks.push(item.storage_type===requirements.storageType);
  if(requirements.operationType)checks.push(item.operation_type===requirements.operationType||item.operation_type==='both');
  if(requirements.quantity&&requirements.quantity>0)checks.push(Number(item.available_capacity_sqm)>=requirements.quantity);
  const missingServices=missing(item.services,requirements.services);
  const security=[...(item.security_features??[]),...(item.security_24_7?['24/7 security']:[]),...(item.fire_safety_system?['fire safety system']:[])];
  const missingSecurity=missing(security,requirements.security);const missingCertifications=missing(item.certifications,requirements.certifications);
  if(requirements.services?.length)checks.push(...requirements.services.map(value=>!missingServices.includes(value)));
  if(requirements.security?.length)checks.push(...requirements.security.map(value=>!missingSecurity.includes(value)));
  if(requirements.certifications?.length)checks.push(...requirements.certifications.map(value=>!missingCertifications.includes(value)));
  if(!checks.length)checks.push(Number(item.available_capacity_sqm)>0);
  const matched=checks.filter(Boolean).length;
  return{score:Math.round(matched/checks.length*100),matched,total:checks.length,missingServices,missingSecurity,missingCertifications};
}
