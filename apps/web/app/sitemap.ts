import type { MetadataRoute } from 'next';
import { indexable, siteUrl } from './lib/seo';
import { seoVehicles } from './lib/rentalSeo';
import {vehiclePath} from './lib/vehicleUrl';
import {rentalGuides} from './blog/rentalGuides';
export default async function sitemap():Promise<MetadataRoute.Sitemap>{
 if(!indexable)return [];
 const paths=['','/cars','/services','/gallery','/about','/contact','/faq','/how-it-works','/blog','/locations','/offers','/rental-requirements','/rental-support',...rentalGuides.map(g=>`/blog/articles/${g.slug}`)];
 const vehicles=await seoVehicles();
 return [...paths.map(path=>({url:`${siteUrl}${path}`,changeFrequency:(path?'monthly':'weekly') as 'monthly'|'weekly',priority:path?0.7:1})),...rentalGuides.map(g=>({url:`${siteUrl}/ar/blog/articles/${g.slug}`,changeFrequency:'monthly' as const,priority:0.7})),...vehicles.map(v=>({url:`${siteUrl}${vehiclePath(v.name,v.public_id,v)}`,changeFrequency:'weekly' as const,priority:0.8}))];
}
