import type {Metadata} from 'next';
import {seoVehicle} from '../../lib/rentalSeo';
import {indexable,siteUrl} from '../../lib/seo';
import {vehiclePath} from '../../lib/vehicleUrl';

export async function generateMetadata({params}:{params:Promise<{id:string}>}):Promise<Metadata>{
 const {id}=await params;const v=await seoVehicle(id);
 if(!v)return {title:'Vehicle details',robots:{index:false,follow:false}};
 const path=vehiclePath(v.name,v.public_id,v);
 const title=`Rent ${v.name} in ${v.branch}`;
 const description=`Explore the ${v.year} ${v.name} with Maestro Rent a Car in ${v.branch}. Check availability and request daily, weekly or monthly rental rates.`;
 const image=v.image_url ? new URL(v.image_url,siteUrl).toString() : undefined;
 return {title,description,keywords:[`${v.name} rental`,`${v.brand} rental ${v.branch}`,`${v.category} car rental UAE`],alternates:{canonical:path},openGraph:{type:'website',siteName:'Maestro Rent a Car',title,description,url:path,...(image?{images:[{url:image,alt:v.name}]}:{})},twitter:{card:'summary_large_image',title,description,...(image?{images:[image]}:{})}};
}
export default async function Layout({children,params}:{children:React.ReactNode;params:Promise<{id:string}>}){
 const {id}=await params;const v=indexable?await seoVehicle(id):null;
 const schema=v?{'@context':'https://schema.org','@type':'Car',name:v.name,brand:{'@type':'Brand',name:v.brand},modelDate:String(v.year),...(v.image_url?{image:new URL(v.image_url,siteUrl).toString()}:{}),url:`${siteUrl}${vehiclePath(v.name,v.public_id,v)}`} : null;
 return <>{schema&&<script type="application/ld+json" dangerouslySetInnerHTML={{__html:JSON.stringify(schema).replace(/</g,'\\u003c')}}/>}{children}</>;
}
