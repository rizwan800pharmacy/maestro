'use client';
import Link from 'next/link';
import {useParams} from 'next/navigation';
import {ArrowLeft,ArrowUpRight} from 'lucide-react';
import MaestroInfo from '../../../components/MaestroInfo';
import {useWebsiteLanguage} from '../../../components/WebsiteLanguage';
import {rentalGuides} from '../../rentalGuides';
export default function RentalGuide(){const {language}=useWebsiteLanguage();const ar=language==='ar';const {slug}=useParams<{slug:string}>();const guide=rentalGuides.find(item=>item.slug===slug);if(!guide)return <MaestroInfo eyebrow={ar?'دليل مايسترو':'MAESTRO JOURNAL'} title={ar?'الدليل غير موجود':'Guide not found'}><Link className="m-outline" href="/blog">{ar?'العودة إلى المدونة':'Back to the journal'} ↗</Link></MaestroInfo>;return <MaestroInfo eyebrow={ar?'دليل التأجير':'RENTAL GUIDE'} title={ar?guide.titleAr:guide.title} heroImage={guide.image}><article className="m-guide-article"><Link href="/blog" className="m-vehicle-back"><ArrowLeft size={16}/>{ar?'العودة إلى المدونة':'Back to the journal'}</Link><p className="m-guide-lead">{ar?guide.excerptAr:guide.excerpt}</p>{guide.sections.map(section=><section key={section.heading}><h2>{ar?section.headingAr:section.heading}</h2><p>{ar?section.bodyAr:section.body}</p></section>)}<div className="m-guide-cta"><div><h3>{ar?'هل تحتاج إلى مساعدة؟':'Ready for your next drive?'}</h3><p>{ar?'فريق مايسترو هنا لمساعدتك.':'Our team is here to help you choose.'}</p></div><Link href="/cars" className="m-btn">{ar?'تصفح السيارات':'Explore vehicles'} <ArrowUpRight size={16}/></Link></div></article></MaestroInfo>}
