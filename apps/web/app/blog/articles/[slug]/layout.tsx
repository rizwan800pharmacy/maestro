import type {Metadata} from 'next';
import {rentalGuides} from '../../rentalGuides';
import {siteUrl} from '../../../lib/seo';
export async function generateMetadata({params}:{params:Promise<{slug:string}>}):Promise<Metadata>{
 const {slug}=await params;const guide=rentalGuides.find(g=>g.slug===slug);
 if(!guide)return {title:'Guide not found',robots:{index:false,follow:false}};
 const path=`/blog/articles/${guide.slug}`;const image=new URL(guide.image,siteUrl).toString();
 return {title:guide.title,description:guide.excerpt,alternates:{canonical:path,languages:{en:path,ar:`/ar/blog/articles/${guide.slug}`}},openGraph:{type:'article',title:guide.title,description:guide.excerpt,url:path,images:[{url:image,alt:guide.title}]},twitter:{card:'summary_large_image',title:guide.title,description:guide.excerpt,images:[image]}};
}
export default function Layout({children}:{children:React.ReactNode}){return children}
