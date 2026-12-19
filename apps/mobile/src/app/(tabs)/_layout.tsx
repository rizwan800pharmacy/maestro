import { Tabs } from 'expo-router';
import { Ionicons } from '@expo/vector-icons';
import { Pressable, StyleSheet, Text, View } from 'react-native';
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
function MaestroTabBar({state,descriptors,navigation}:BottomTabBarProps){
 const insets=useSafeAreaInsets();
 const {rtl,t}=useLanguage();
 return <View style={[styles.shell,{paddingBottom:insets.bottom}]}><View style={[styles.bar,rtl&&{flexDirection:'row-reverse'}]}>{state.routes.map((route,index)=>{
  const config=items[route.name];if(!config)return null;const selected=state.index===index;const main=route.name==='home';const options=descriptors[route.key].options;
  return <Pressable key={route.key} accessibilityRole="tab" accessibilityState={{selected}} accessibilityLabel={options.tabBarAccessibilityLabel || t(config.label)} onPress={()=>{const event=navigation.emit({type:'tabPress',target:route.key,canPreventDefault:true});if(!selected&&!event.defaultPrevented)navigation.navigate(route.name,route.params);}} onLongPress={()=>navigation.emit({type:'tabLongPress',target:route.key})} style={[styles.item,main&&styles.mainItem]}>
   <View style={[styles.icon,main&&styles.mainIcon,selected&&!main&&styles.selectedIcon]}><Ionicons name={selected?config.active:config.icon} size={main?28:22} color={main?'#fff':selected?'#9a722c':'#879587'}/></View>
   <Text numberOfLines={1} style={[styles.label,selected&&styles.active,main&&styles.mainLabel]}>{t(config.label)}</Text>
  </Pressable>;
 })}</View></View>;
}
export default function TabsLayout(){const reduce=useReducedMotion();return <Tabs tabBar={props=><MaestroTabBar {...props}/>} screenOptions={{headerShown:false,animation:reduce?'none':'fade'}}>
 <Tabs.Screen name="search"/><Tabs.Screen name="arrivals"/><Tabs.Screen name="home"/><Tabs.Screen name="offers"/><Tabs.Screen name="account"/>
 </Tabs>;}
const styles=StyleSheet.create({shell:{backgroundColor:'#fff'},bar:{height:76,paddingHorizontal:6,paddingBottom:4,flexDirection:'row',alignItems:'center',borderTopWidth:1,borderColor:'#e1e8de',backgroundColor:'#fff',overflow:'visible',elevation:10},item:{flex:1,height:66,alignItems:'center',justifyContent:'center',gap:3},mainItem:{transform:[{translateY:-18}]},icon:{width:38,height:34,alignItems:'center',justifyContent:'center',borderRadius:13},selectedIcon:{backgroundColor:'#f3eee2'},mainIcon:{width:62,height:62,borderRadius:31,borderWidth:5,borderColor:'#f8f8f3',backgroundColor:'#b58b3d',shadowColor:'#78551d',shadowOpacity:0.3,shadowRadius:12,shadowOffset:{width:0,height:6},elevation:12},label:{fontSize:10,fontWeight:'700',color:'#879587'},active:{color:'#9a722c'},mainLabel:{marginTop:1,color:'#9a722c'}});
