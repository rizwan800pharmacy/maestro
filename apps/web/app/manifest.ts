import type { MetadataRoute } from 'next';
export default function manifest():MetadataRoute.Manifest{return {name:'Maestro Rent a Car',short_name:'Maestro',start_url:'/',display:'standalone',theme_color:'#1b231e',background_color:'#ffffff',icons:[{src:'/maestro-icon.svg',sizes:'any',type:'image/svg+xml'}]};}
