import type { Metadata } from 'next';
export const metadata: Metadata = {title:'Car rental services',description:'Explore daily, weekly and monthly car rental options in Dubai and Abu Dhabi.',alternates:{canonical:'/services'}};
export default function Layout({children}:{children:React.ReactNode}){return children;}
