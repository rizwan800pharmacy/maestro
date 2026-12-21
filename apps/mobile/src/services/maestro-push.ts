import * as Device from 'expo-device';
import * as Notifications from 'expo-notifications';
import * as SecureStore from 'expo-secure-store';
import {getMessaging,getToken,registerDeviceForRemoteMessages} from '@react-native-firebase/messaging';
import {Platform} from 'react-native';
import {api} from './api';
const installationKey='maestro.fcm.installation';
async function installationId(){let id=await SecureStore.getItemAsync(installationKey);if(!id){id=`maestro_${Date.now()}_${Math.random().toString(36).slice(2)}`;await SecureStore.setItemAsync(installationKey,id)}return id}
// Call only after obtaining an authenticated Maestro customer token and consent.
export async function registerMaestroPush(accessToken:string,locale:'en'|'ar'){
 if(!Device.isDevice||!['android','ios'].includes(Platform.OS))return {registered:false,reason:'physical-device-required'};
 if(Platform.OS==='android')await Notifications.setNotificationChannelAsync('default',{name:'Maestro updates',importance:Notifications.AndroidImportance.HIGH});
 let permission=await Notifications.getPermissionsAsync();if(permission.status!=='granted')permission=await Notifications.requestPermissionsAsync();if(permission.status!=='granted')return {registered:false,reason:'permission-denied'};
 const messaging=getMessaging();if(Platform.OS==='ios')await registerDeviceForRemoteMessages(messaging);
 const token=await getToken(messaging);await api('/maestro-customer-auth/push-devices',{method:'POST',body:JSON.stringify({installation_id:await installationId(),platform:Platform.OS,push_token:token,locale})},accessToken);return {registered:true};
}
export async function removeMaestroPush(accessToken:string){const id=await SecureStore.getItemAsync(installationKey);if(!id)return;await api(`/maestro-customer-auth/push-devices/${encodeURIComponent(id)}`,{method:'DELETE'},accessToken)}
