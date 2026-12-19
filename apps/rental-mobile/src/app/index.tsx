import { useEffect, useState } from 'react';
import { AccessibilityInfo, Animated, Easing, Image, StyleSheet, View } from 'react-native';
import { router } from 'expo-router';
import { useLanguage } from '@/i18n';

export default function Welcome(){
 const {t}=useLanguage();const [opacity]=useState(()=>new Animated.Value(0));const [scale]=useState(()=>new Animated.Value(0.9));const [line]=useState(()=>new Animated.Value(0));
 useEffect(()=>{let mounted=true;let timer:ReturnType<typeof setTimeout>|undefined;AccessibilityInfo.isReduceMotionEnabled().then(reduced=>{if(!mounted)return;if(reduced){opacity.setValue(1);scale.setValue(1);line.setValue(1);timer=setTimeout(()=>router.replace('/home'),350);return;}Animated.parallel([Animated.timing(opacity,{toValue:1,duration:650,useNativeDriver:true}),Animated.timing(scale,{toValue:1,duration:1100,easing:Easing.out(Easing.cubic),useNativeDriver:true}),Animated.timing(line,{toValue:1,duration:900,delay:250,useNativeDriver:true})]).start();timer=setTimeout(()=>router.replace('/home'),1700);}).catch(()=>{if(mounted)router.replace('/home');});return()=>{mounted=false;if(timer)clearTimeout(timer);};},[line,opacity,scale]);
 return <View style={s.screen}><Animated.View style={[s.mark,{opacity,transform:[{scale}]}]}><Image source={require('../../assets/images/maestro-logo.png')} resizeMode="contain" style={s.logo}/></Animated.View><Animated.View style={[s.rule,{opacity:line,transform:[{scaleX:line}]}]}/><Animated.Text style={[s.caption,{opacity:line}]}>{t('YOUR JOURNEY STARTS HERE')}</Animated.Text></View>;
}
const s=StyleSheet.create({screen:{flex:1,backgroundColor:'#17211b',alignItems:'center',justifyContent:'center'},mark:{width:'80%',alignItems:'center'},logo:{width:'100%',height:125},rule:{height:1,width:94,backgroundColor:'#c6a15b',marginTop:20},caption:{color:'#c6a15b',fontSize:10,letterSpacing:2.5,fontWeight:'700',marginTop:22}});
