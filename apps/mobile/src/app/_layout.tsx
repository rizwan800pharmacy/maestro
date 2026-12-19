import { Stack } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import { LanguageProvider } from '@/i18n';
import { useReducedMotion } from 'react-native-reanimated';
export default function Layout(){const reduce=useReducedMotion();return <LanguageProvider><StatusBar style="dark"/><Stack screenOptions={{headerShown:false,animation:reduce?'none':'fade',contentStyle:{backgroundColor:'#061e16'}}}/></LanguageProvider>;}
