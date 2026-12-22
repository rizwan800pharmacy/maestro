'use client';
import {useEffect,useMemo,useState} from 'react';
import Link from 'next/link';
import {ArrowUpRight,BookOpen} from 'lucide-react';
import type {CmsContent} from '../lib/cms';
import {useWebsiteLanguage} from '../components/WebsiteLanguage';
import {rentalGuides} from './rentalGuides';
type Item={key:string;href:string;title:string;excerpt:string;image:string;search:string};
export default function RelatedPosts({currentSlug,currentTitle,locale}:{currentSlug:string;currentTitle:string;locale?:string}){
 const {language}=useWebsiteLanguage();const ar=(locale||language)==='ar';const lang=ar?'ar':'en';const [posts,setPosts]=useState<CmsContent[]>([]);
 useEffect(()=>{const c=new AbortController();setPosts([]);fetch(`/backend/api/v1/content/posts/${lang}`,{signal:c.signal}).then(r=>r.ok?r.json():null).then(p=>setPosts(Array.isArray(p?.data)?p.data:[])).catch(()=>{});return()=>c.abort()},[lang]);
 const related=useMemo(()=>{const terms=currentTitle.toLowerCase().split(/[^\p{L}\p{N}]+/u).filter(word=>word.length>3);const guides:Item[]=rentalGuides.filter(g=>g.slug!==currentSlug).map(g=>({key:`guide-${g.slug}`,href:`/blog/articles/${g.slug}`,title:ar?g.titleAr:g.title,excerpt:ar?g.excerptAr:g.excerpt,image:g.image,search:`${g.title} ${g.excerpt} ${g.titleAr} ${g.excerptAr}`}));const cms:Item[]=posts.filter(post=>post.slug!==currentSlug).map(post=>{const block=post.blocks?.find(b=>b.type==='image_text'&&typeof b.data.image_url==='string');return {key:`cms-${post.page_id}`,href:`/blog/${lang}/${encodeURIComponent(post.slug)}`,title:post.title,excerpt:post.excerpt||'',image:block?String(block.data.image_url):'/assets/maestro/bmw.jpg',search:`${post.title} ${post.excerpt||''}`}});return [...guides,...cms].map((item,index)=>({...item,index,score:terms.filter(term=>item.search.toLowerCase().includes(term)).length})).sort((a,b)=>b.score-a.score||a.index-b.index).slice(0,4)},[ar,currentSlug,currentTitle,lang,posts]);
 if(!related.length)return null;
 return <aside className="m-related-posts" aria-label={ar?'مقالات ذات صلة':'Related articles'}><div className="m-related-heading"><div><p className="m-eyebrow">{ar?'اكتشف المزيد':'KEEP EXPLORING'}</p><h2>{ar?'مقالات ذات صلة':'Related articles'}</h2></div><BookOpen size={20}/></div><div className="m-related-list">{related.map(item=><Link href={item.href} className="m-related-item" key={item.key}><img src={item.image} alt="" loading="lazy"/><span><strong>{item.title}</strong><small>{ar?'اقرأ المقال':'Read article'} <ArrowUpRight size={13}/></small></span></Link>)}</div><Link className="m-related-all" href="/blog">{ar?'عرض جميع المقالات':'View all articles'} <ArrowUpRight size={15}/></Link></aside>;
}
