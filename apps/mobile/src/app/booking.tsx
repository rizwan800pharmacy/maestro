import {useLocalSearchParams} from 'expo-router';
import CustomerWeb from '@/components/customer-web';
import {useLanguage} from '@/i18n';
export default function Booking(){const {id}=useLocalSearchParams<{id:string}>();const {rtl}=useLanguage();return <CustomerWeb path={`/vehicles/${encodeURIComponent(id||'')}`} title={rtl?'طلب الحجز':'Rental request'}/>}
