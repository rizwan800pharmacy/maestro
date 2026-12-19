import type { MetadataRoute } from 'next';
import { indexable, siteUrl } from './lib/seo';
export default function robots():MetadataRoute.Robots{return indexable?{rules:{userAgent:'*',allow:'/',disallow:['/admin/','/account/','/operations','/backend/','/api/','/support/','/login','/signup','/customer-login','/customer-account']},sitemap:`${siteUrl}/sitemap.xml`}:{rules:{userAgent:'*',disallow:'/'}};}
