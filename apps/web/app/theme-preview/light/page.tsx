import type {Metadata} from 'next';
import LightHome from './LightHome';

export const metadata:Metadata={title:'Light homepage preview',robots:{index:false,follow:false}};
export default function LightThemePreview(){return <LightHome/>}
