'use client';
import Link from 'next/link';
import {BadgeCheck,CarFront,FileCheck2, Globe2, ShieldCheck, UserRoundCheck} from 'lucide-react';
import MaestroInfo from '../components/MaestroInfo';
import {useWebsiteLanguage} from '../components/WebsiteLanguage';

export default function RentalRequirements(){
 const {language}=useWebsiteLanguage();const ar=language==='ar';
 const cards=[
  {Icon:UserRoundCheck,en:'Driver eligibility',ar:'أهلية السائق',desc:'Our team will confirm the minimum driver age and driving experience for your selected vehicle.',descAr:'سيؤكد فريقنا الحد الأدنى للعمر والخبرة المطلوبة للسيارة المختارة.'},
  {Icon:FileCheck2,en:'Driving licence',ar:'رخصة القيادة',desc:'Provide a valid driving licence. Licence eligibility depends on your residency and the issuing country.',descAr:'يرجى تقديم رخصة قيادة سارية. تعتمد الأهلية على الإقامة وبلد إصدار الرخصة.'},
  {Icon:Globe2,en:'Identity and travel documents',ar:'الهوية ووثائق السفر',desc:'UAE residents may be asked for an Emirates ID. Visitors may be asked for a passport and visa where applicable.',descAr:'قد يُطلب من المقيمين تقديم الهوية الإماراتية، ومن الزوار جواز السفر والتأشيرة عند الاقتضاء.'},
  {Icon:ShieldCheck,en:'Coverage and terms',ar:'التغطية والشروط',desc:'Ask our team about coverage, exclusions, deposit and cancellation terms for your rental.',descAr:'اسأل فريقنا عن التغطية والاستثناءات والتأمين وشروط الإلغاء الخاصة بالإيجار.'},
 ];
 return <MaestroInfo eyebrow={ar?'دليل الاستئجار':'RENTAL GUIDE'} title={ar?'متطلبات استئجار السيارة':'Rental requirements'}><div className="m-service-intro"><div><p className="m-eyebrow">{ar?'استعد لرحلتك':'BEFORE YOU DRIVE'}</p><h2>{ar?'كل ما تحتاج إلى معرفته قبل الانطلاق.':'Everything you need before you drive.'}</h2><p>{ar?'تختلف المتطلبات حسب السائق والسيارة والإقامة. سيؤكد فريق مايسترو التفاصيل قبل تأكيد الحجز.':'Requirements depend on the driver, vehicle and residency. Our team will confirm the details before your rental is approved.'}</p><div className="m-service-actions"><Link href="/cars" className="m-btn">{ar?'تصفح السيارات':'Explore vehicles'} ↗</Link><Link href="/contact" className="m-outline">{ar?'تواصل مع الفريق':'Contact our team'} ↗</Link></div></div><div className="m-service-photo m-service-photo-requirements" aria-hidden="true"/></div><div className="m-service-card-grid">{cards.map(({Icon,en,ar:arabic,desc,descAr})=><article className="m-service-card" key={en}><span><Icon size={23}/></span><h3>{ar?arabic:en}</h3><p>{ar?descAr:desc}</p></article>)}</div><div className="m-service-note"><BadgeCheck/><div><h3>{ar?'التحقق من المستندات':'Document verification'}</h3><p>{ar?'يخضع كل مستند للمراجعة. رفع المستند لا يعني الموافقة تلقائياً.':'Documents are reviewed by our team. Uploading a document does not automatically mean it has been verified.'}</p></div><CarFront/></div></MaestroInfo>;
}
