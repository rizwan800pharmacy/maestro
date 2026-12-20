const configuredUrl=process.env.NEXT_PUBLIC_SITE_URL || 'http://localhost:3200';
export const siteUrl=configuredUrl.replace(/\/$/,'');
// The client demo and local environments must never be indexed accidentally.
const hostname = new URL(siteUrl).hostname.toLowerCase();
export const indexable=process.env.MAESTRO_INDEXABLE==='true' && siteUrl.startsWith('https://') && !['localhost','127.0.0.1','maestroren.omniservex.com'].includes(hostname);
import type { Metadata } from "next";

export function pageMetadata(title: string, description: string, path: string): Metadata {
  return {
    title,
    description,
    alternates: { canonical: path },
    openGraph: { type: 'website', siteName: 'Maestro Rent a Car', title, description, url: path, images: [{url:'/assets/maestro/lamborghini.jpg',alt:'Maestro Rent a Car'}] },
    twitter: { card: 'summary_large_image', title, description, images: ['/assets/maestro/lamborghini.jpg'] },
  };
}

export const privatePageMetadata: Metadata = {
  robots: { index: false, follow: false, noarchive: true },
};
