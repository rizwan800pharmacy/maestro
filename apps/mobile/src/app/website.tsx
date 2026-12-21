import {useLocalSearchParams} from 'expo-router';
import CustomerWeb from '@/components/customer-web';
import {useLanguage} from '@/i18n';
const pages={about:{path:'/about',en:'About Maestro',ar:'عن مايسترو'},faq:{path:'/faq',en:'FAQs',ar:'الأسئلة الشائعة'},requirements:{path:'/rental-requirements',en:'Rental requirements',ar:'متطلبات الإيجار'},cars:{path:'/cars',en:'Search vehicles',ar:'البحث عن السيارات'},services:{path:'/services',en:'Services',ar:'الخدمات'},blog:{path:'/blog',en:'Blog',ar:'المدونة'},gallery:{path:'/gallery',en:'Gallery',ar:'المعرض'},locations:{path:'/locations',en:'Locations',ar:'الفروع'},contact:{path:'/contact',en:'Contact',ar:'تواصل معنا'}} as const;
export default function Website(){const {page}=useLocalSearchParams<{page:string}>();const {rtl}=useLanguage();const data=pages[page as keyof typeof pages]||pages.contact;return <CustomerWeb path={data.path} title={rtl?data.ar:data.en}/>}
