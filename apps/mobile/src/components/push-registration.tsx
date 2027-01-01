import {useEffect} from 'react';
import {AppState} from 'react-native';
import {getMessaging,onTokenRefresh} from '@react-native-firebase/messaging';
import {useLanguage} from '@/i18n';
import {customerToken} from '@/services/customer-auth';
import {registerMaestroPush} from '@/services/maestro-push';
export function PushRegistration(){
 const {language}=useLanguage();
 useEffect(()=>{let active=true;async function sync(){try{const token=await customerToken();if(active)await registerMaestroPush(token,language,true)}catch{/* Retry when the app next becomes active. */}}void sync();const app=AppState.addEventListener('change',state=>{if(state==='active')void sync()});const unsubscribe=onTokenRefresh(getMessaging(),()=>void sync());return()=>{active=false;app.remove();unsubscribe()}},[language]);
 return null;
}
