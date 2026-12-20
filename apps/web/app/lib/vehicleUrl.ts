/** Stable, unique vehicle URLs: the identifier survives changes to the display name. */
export function vehiclePath(name:string,id:string):string {
 const slug=name.normalize('NFKD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'').slice(0,80).replace(/-+$/,'')||'car';
 return `/vehicles/${slug}-${encodeURIComponent(id)}`;
}
export function vehicleId(segment:string):string|null {
 const match=segment.match(/(?:^|-)([0-9A-HJKMNP-TV-Z]{26})$/i);
 return match?match[1].toUpperCase():null;
}
