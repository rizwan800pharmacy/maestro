import type { MetadataRoute } from 'next';
import { indexable, siteUrl } from './lib/seo';
export default function sitemap():MetadataRoute.Sitemap {if(!indexable)return [];return ['','/cars','/services','/gallery','/about','/contact','/faq','/how-it-works','/blog','/blog/articles/documents-for-renting-a-car','/blog/articles/choosing-the-right-rental-car','/blog/articles/before-you-collect-your-rental','/locations','/offers','/rental-requirements','/rental-support'].map(path=>({url:`${siteUrl}${path}`,changeFrequency:path?'monthly':'weekly',priority:path?0.7:1}));}
