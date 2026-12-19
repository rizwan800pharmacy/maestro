import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import { CtaBand, MarketingShell, PageHero } from '../../../components/MarketingShell';
import { fallbackArticles } from '../../fallbackArticles';

export function generateStaticParams(){return fallbackArticles.map(article=>({slug:article.slug}));}
export async function generateMetadata({params}:{params:Promise<{slug:string}>}):Promise<Metadata>{const {slug}=await params;const article=fallbackArticles.find(item=>item.slug===slug);return article?{title:article.title,description:article.excerpt}:{title:'Guide not found'};}
export default async function GuidePage({params}:{params:Promise<{slug:string}>}){const {slug}=await params;const article=fallbackArticles.find(item=>item.slug===slug);if(!article)notFound();return <MarketingShell><PageHero eyebrow={article.category} title={article.title} description={article.excerpt} image={article.image}/><article className="content-section policy-content">{article.sections.map(section=><section key={section[0]}><h2>{section[0]}</h2><p>{section[1]}</p></section>)}</article><CtaBand title="Turn the guide into a clear requirement."/></MarketingShell>}
