import { privatePageMetadata } from '../../lib/seo';
export const metadata = { ...privatePageMetadata, title: 'Content management' };
export default function Layout({ children }: { children: React.ReactNode }) { return children; }
