import type {Metadata} from 'next';
import DriveHome from './DriveHome';

export const metadata: Metadata = {title:'Maestro | Drive preview',robots:{index:false,follow:false}};
export default function Page(){return <DriveHome/>}
