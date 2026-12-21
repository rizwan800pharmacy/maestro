import { Tabs } from 'expo-router';
import { Ionicons } from '@expo/vector-icons';
import { useEffect, useState } from 'react';
import { Animated, Easing, Pressable, StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { useLanguage } from '@/i18n';
import { useReducedMotion } from 'react-native-reanimated';

type Icon = React.ComponentProps<typeof Ionicons>['name'];
type BottomTabBarProps = Parameters<NonNullable<React.ComponentProps<typeof Tabs>['tabBar']>>[0];
const items:Record<string,{label:string;icon:Icon;active:Icon}>={
 search:{label:'Search',icon:'search-outline',active:'search'},
 arrivals:{label:'New Cars',icon:'sparkles-outline',active:'sparkles'},
 home:{label:'Home',icon:'home',active:'home'},
 offers:{label:'Offers',icon:'pricetag-outline',active:'pricetag'},
 account:{label:'Account',icon:'person-outline',active:'person'},
};
function TabIcon({config,selected,main,label}:{config:{icon:Icon;active:Icon};selected:boolean;main:boolean;label:string}){
 const reduce=useReducedMotion();
 const [progress]=useState(()=>new Animated.Value(selected?1:0));
 useEffect(()=>{
  if(reduce){progress.setValue(selected?1:0);return;}
  const animation=Animated.timing(progress,{toValue:selected?1:0,duration:200,easing:Easing.out(Easing.cubic),useNativeDriver:true});
  animation.start();return()=>animation.stop();
 },[progress,reduce,selected]);
 return <>
  <Animated.View style={[styles.icon,main&&styles.mainIcon,selected&&!main&&styles.selectedIcon,{transform:[{scale:progress.interpolate({inputRange:[0,1],outputRange:[1,1.08]})}]}]}><Ionicons name={selected?config.active:config.icon} size={main?23:21} color={main?'#09271c':selected?'#ebc77d':'#adc2b1'}/></Animated.View>
  <Text numberOfLines={1} style={[styles.label,selected&&styles.activeLabel]}>{label}</Text>
 </>;
}
function MaestroTabBar({state,descriptors,navigation}:BottomTabBarProps){
 const insets=useSafeAreaInsets();
 const {rtl,t}=useLanguage();
 return <View style={[styles.shell,{paddingBottom:insets.bottom}]}><View style={[styles.bar,rtl&&{flexDirection:'row-reverse'}]}>{state.routes.map((route,index)=>{
  const config=items[route.name];if(!config)return null;const selected=state.index===index;const main=route.name==='home';const options=descriptors[route.key].options;
  return <Pressable key={route.key} accessibilityRole="tab" accessibilityState={{selected}} accessibilityLabel={options.tabBarAccessibilityLabel || t(config.label)} onPress={()=>{const event=navigation.emit({type:'tabPress',target:route.key,canPreventDefault:true});if(!selected&&!event.defaultPrevented)navigation.navigate(route.name,route.params);}} onLongPress={()=>navigation.emit({type:'tabLongPress',target:route.key})} style={[styles.item,main&&styles.mainItem]}>
   <TabIcon config={config} selected={selected} main={main} label={t(config.label)}/>
  </Pressable>;
 })}</View></View>;
}
export default function TabsLayout(){const reduce=useReducedMotion();return <Tabs tabBar={props=><MaestroTabBar {...props}/>} screenOptions={{headerShown:false,animation:reduce?'none':'fade'}}>
 <Tabs.Screen name="search"/><Tabs.Screen name="arrivals"/><Tabs.Screen name="home"/><Tabs.Screen name="offers"/><Tabs.Screen name="account"/>
 </Tabs>;}
const styles=StyleSheet.create({shell:{backgroundColor:'#09271c'},bar:{height:64,paddingHorizontal:6,flexDirection:'row',alignItems:'center',borderTopWidth:1,borderColor:'#315340',backgroundColor:'#09271c',overflow:'visible',elevation:10},item:{flex:1,height:64,alignItems:'center',justifyContent:'center',gap:2},mainItem:{transform:[{translateY:-5}]},icon:{width:42,height:32,alignItems:'center',justifyContent:'center',borderRadius:12},selectedIcon:{backgroundColor:'#294b34'},mainIcon:{width:43,height:43,borderRadius:22,borderWidth:3,borderColor:'#09271c',backgroundColor:'#d5b46e',shadowColor:'#000',shadowOpacity:0.25,shadowRadius:8,shadowOffset:{width:0,height:4},elevation:8},label:{color:'#b6c8b8',fontSize:10,fontWeight:'600',textAlign:'center'},activeLabel:{color:'#ebc77d',fontWeight:'700'}});
