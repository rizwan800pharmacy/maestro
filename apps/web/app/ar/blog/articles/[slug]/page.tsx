import type {Metadata} from 'next';
import Link from 'next/link';
import {notFound} from 'next/navigation';
import MaestroInfo from '../../../../components/MaestroInfo';
import {rentalGuides} from '../../../../blog/rentalGuides';
import {siteUrl} from '../../../../lib/seo';

type Props={params:Promise<{slug:string}>};
export async function generateMetadata({params}:Props):Promise<Metadata>{
 const {slug}=await params;const guide=rentalGuides.find(g=>g.slug===slug);
 if(!guide)return {title:'الدليل غير موجود',robots:{index:false,follow:false}};
 const path=`/ar/blog/articles/${guide.slug}`;const en=`/blog/articles/${guide.slug}`;const image=new URL(guide.image,siteUrl).toString();
 return {title:guide.titleAr,description:guide.excerptAr,alternates:{canonical:path,languages:{en,ar:path}},openGraph:{type:'article',locale:'ar_AE',title:guide.titleAr,description:guide.excerptAr,url:path,images:[{url:image,alt:guide.titleAr}]},twitter:{card:'summary_large_image',title:guide.titleAr,description:guide.excerptAr,images:[image]}};
}
export default async function ArabicGuide({params}:Props){
 const {slug}=await params;const guide=rentalGuides.find(g=>g.slug===slug);if(!guide)notFound();
 return <MaestroInfo eyebrow="دليل التأجير" title={guide.titleAr} heroImage={guide.image}><article className="m-guide-article" lang="ar" dir="rtl"><Link className="m-vehicle-back" href="/blog">العودة إلى المدونة ↗</Link><p className="m-guide-lead">{guide.excerptAr}</p>{guide.sections.map(section=><section key={section.heading}><h2>{section.headingAr}</h2><p>{section.bodyAr}</p></section>)}<div className="m-guide-cta"><div><h3>هل تحتاج إلى مساعدة؟</h3><p>فريق مايسترو هنا لمساعدتك.</p></div><Link href="/cars" className="m-btn">تصفح السيارات ↗</Link></div><p><Link href={`/blog/articles/${guide.slug}`} hrefLang="en">Read in English</Link></p></article></MaestroInfo>;
}
