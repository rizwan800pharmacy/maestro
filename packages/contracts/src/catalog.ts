export type Warehouse = { id: string; name: string; location: string; category: string; image: string; available: number; total: number; rate: number | null; amenities: string[]; status: 'Published' | 'Under review'; operationType?: string | null; storageCategories?: string[]; carrierTypes?: string[]; services?: string[]; airConditioned?: boolean; fireSafetySystem?: boolean; security24x7?: boolean; backupPower?: boolean; ratePeriod?: string; priceUnit?: string; handlingFee?: number | null; otherCharges?: number | null };
export const warehouses: Warehouse[] = [
{id:'LI-AE1001',name:'Jebel Ali Logistics Hub',location:'Dubai',category:'General goods',image:'ambient.jpg',available:2400,total:8000,rate:32,amenities:['24/7 security','Loading bays','Racking'],status:'Published'},
{id:'LI-AE1002',name:'Dubai South Cold Storage',location:'Dubai',category:'Cold storage',image:'cold.jpg',available:850,total:3200,rate:68,amenities:['Temperature control','Loading bays','24/7 security'],status:'Published'},
{id:'LI-AE1003',name:'Sharjah Industrial Warehouse',location:'Sharjah',category:'General goods',image:'ambient.jpg',available:1800,total:5000,rate:24,amenities:['Forklifts','Loading bays','24/7 security'],status:'Published'},
{id:'LI-AE1004',name:'Mussafah Open Storage',location:'Abu Dhabi',category:'Open yard',image:'yard.jpg',available:4200,total:10000,rate:null,amenities:['Vehicle access','24/7 security'],status:'Published'},
{id:'LI-AE1005',name:'Al Quoz Distribution Centre',location:'Dubai',category:'General goods',image:'ambient.jpg',available:1200,total:4000,rate:38,amenities:['Racking','Forklifts','Loading bays'],status:'Under review'}
];
export type ApiError = { type: string; title: string; status: number; detail: string; request_id: string; errors?: Record<string,string[]> };
export type Page<T> = { data:T[]; meta:{page:number;per_page:number;total:number}; links:{next:string|null;prev:string|null} };
