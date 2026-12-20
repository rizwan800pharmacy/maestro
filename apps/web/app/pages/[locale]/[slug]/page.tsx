import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import { CmsBlocks } from '../../../components/CmsBlocks';
import { MarketingShell } from '../../../components/MarketingShell';
import { getCmsPage } from '../../../lib/cms';
import { indexable } from '../../../lib/seo';

type Props = { params: Promise<{ locale: string; slug: string }> };

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { locale, slug } = await params;
  const page = await getCmsPage(locale, slug);
  if (!page) return { title: 'Page not found', robots: { index: false, follow: false } };
  return { title: page.seo.title ?? page.title, description: page.seo.description ?? page.excerpt,
    alternates: page.seo.canonical_url ? { canonical: page.seo.canonical_url } : undefined,
    robots: !indexable || page.seo.robots === 'noindex,nofollow' ? { index: false, follow: false } : { index: true, follow: true },
    openGraph: { title: page.seo.title ?? page.title, description: page.seo.description ?? page.excerpt ?? undefined, images: page.seo.image ? [page.seo.image] : undefined } };
}

export default async function CmsPage({ params }: Props) {
  const { locale, slug } = await params;
  const page = await getCmsPage(locale, slug);
  if (!page) notFound();
  return <MarketingShell><article lang={locale} dir={locale === 'ar' ? 'rtl' : 'ltr'}><CmsBlocks blocks={page.blocks}/></article></MarketingShell>;
}
