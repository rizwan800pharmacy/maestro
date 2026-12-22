import type { Metadata } from 'next';
import 'react-international-phone/style.css';
import './demo-base.css';
import { SocialAttribution } from './components/SocialAttribution';
import { indexable, siteUrl } from './lib/seo';
import { WebsiteLanguageProvider } from './components/WebsiteLanguage';
import NavigationLoader from './components/NavigationLoader';
import CustomerMotion from './components/CustomerMotion';
import FloatingWhatsApp from './components/FloatingWhatsApp';
export const metadata:Metadata={metadataBase:new URL(siteUrl),icons:{icon:'/maestro-favicon.png?v=2'},applicationName:'Maestro Rent a Car',title:{default:'Maestro Rent a Car | Your next great drive',template:'%s | Maestro Rent a Car'},description:'Discover economy, luxury, SUV and sports car rentals in Dubai and Abu Dhabi. Daily, weekly and monthly rental options.',robots:{index:indexable,follow:indexable},openGraph:{type:'website',siteName:'Maestro Rent a Car',title:'Maestro Rent a Car',description:'Your next great drive in Dubai & Abu Dhabi.',images:['/assets/maestro/lamborghini.jpg']},twitter:{card:'summary_large_image',title:'Maestro Rent a Car',description:'Explore car rental in Dubai and Abu Dhabi.',images:['/assets/maestro/lamborghini.jpg']}};
const businessSchema={'@context':'https://schema.org','@type':'AutoRental',name:'Maestro Rent a Car',url:siteUrl,telephone:'+971-4-266-6277',address:{'@type':'PostalAddress',streetAddress:'Lamcy Residence Building, Shop No. 11, Oud Metha',addressLocality:'Dubai',addressCountry:'AE'}};
export default function RootLayout({children}:{children:React.ReactNode}){return <html lang="en"><body>{indexable&&<script type="application/ld+json" dangerouslySetInnerHTML={{__html:JSON.stringify(businessSchema).replace(/</g,'\\u003c')}}/>}<WebsiteLanguageProvider><NavigationLoader/><CustomerMotion/><SocialAttribution />{children}<FloatingWhatsApp/></WebsiteLanguageProvider></body></html>;}
