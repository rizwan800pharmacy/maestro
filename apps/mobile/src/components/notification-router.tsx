import {useEffect,useRef} from 'react';
import {router,useRootNavigationState,type Href} from 'expo-router';
import {getInitialNotification,getMessaging,onMessage,onNotificationOpenedApp} from '@react-native-firebase/messaging';
import * as Notifications from 'expo-notifications';

type PushData=Record<string,unknown>;
function safeId(value:unknown):string|null{return typeof value==='string'&&/^[a-zA-Z0-9_-]{1,100}$/.test(value)?value:null}
export function NotificationRouter(){
 const root=useRootNavigationState();const pending=useRef<PushData|null>(null);const ready=useRef(false);const last=useRef('');
 useEffect(()=>{ready.current=!!root?.key;if(ready.current&&pending.current){const data=pending.current;pending.current=null;open(data)}},[root?.key]);
 function open(data:PushData){if(!ready.current){pending.current=data;return}const type=data.type;const id=safeId(data.vehicle_id||data.rental_id||data.reference);if(type==='vehicle'&&id)router.push({pathname:'/vehicle/[id]',params:{id}});else if(type==='offer')router.push('/offers');else if(type==='rental'&&id)router.push(`/rental/${id}` as Href)}
 useEffect(()=>{function handle(data:PushData|undefined,messageId?:string){if(!data)return;const key=messageId||JSON.stringify(data);if(key===last.current)return;last.current=key;open(data)}const messaging=getMessaging();const unsub=onNotificationOpenedApp(messaging,msg=>handle(msg.data,msg.messageId));const foreground=onMessage(messaging,async msg=>{if(!msg.notification?.title&&!msg.notification?.body)return;await Notifications.scheduleNotificationAsync({content:{title:msg.notification?.title||'Maestro',body:msg.notification?.body||'',data:msg.data||{},sound:'default'},trigger:null})});const response=Notifications.addNotificationResponseReceivedListener(event=>handle(event.notification.request.content.data,event.notification.request.identifier));void getInitialNotification(messaging).then(msg=>{if(msg)handle(msg.data,msg.messageId)}).catch(()=>{});return()=>{unsub();foreground();response.remove()}},[]);
 return null;
}
