type VehicleUrlDetails = {year?:number|null;category?:string|null;body_style?:string|null};
function slugPart(value:string):string {
 return value.normalize('NFKD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'');
}
/** The identifier keeps links unique and allows older links to redirect safely. */
export function vehiclePath(name:string,id:string,details:VehicleUrlDetails={}):string {
 let slug=slugPart(name)||'car';
 for(const value of [details.year,details.body_style,details.category]){
  if(value==null||String(value).trim()===''||String(value).toLowerCase()==='null')continue;
  const part=slugPart(String(value));
  if(part&&!(`-${slug}-`).includes(`-${part}-`))slug+=`-${part}`;
 }
 slug=slug.slice(0,110).replace(/-+$/,'');
 return `/vehicles/${slug}-${encodeURIComponent(id)}`;
}
export function vehicleId(segment:string):string|null {
 const match=segment.match(/(?:^|-)([0-9A-HJKMNP-TV-Z]{26})$/i);
 return match?match[1].toUpperCase():null;
}
