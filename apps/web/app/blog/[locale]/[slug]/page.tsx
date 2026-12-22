import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import { CmsBlocks } from '../../../components/CmsBlocks';
import MaestroInfo from '../../../components/MaestroInfo';
import { getCmsPost } from '../../../lib/cms';
import RelatedPosts from '../../RelatedPosts';

type Props = { params: Promise<{ locale: string; slug: string }> };
export async function generateMetadata({ params }: Props): Promise<Metadata> { const { locale, slug } = await params; const post = await getCmsPost(locale, slug); return post ? { title: post.seo.title ?? post.title, description: post.seo.description ?? post.excerpt } : { title: 'Article not found', robots: { index: false, follow: false } }; }
export default async function CmsPost({ params }: Props) { const { locale, slug } = await params; const post = await getCmsPost(locale, slug); if (!post) notFound(); return <MaestroInfo eyebrow={locale === 'ar' ? 'مدونة مايسترو' : 'MAESTRO JOURNAL'} title={post.title}><div className="m-blog-detail-layout"><article className="m-guide-article cms-article" lang={locale} dir={locale === 'ar' ? 'rtl' : 'ltr'}>{post.excerpt && <p className="m-guide-lead">{post.excerpt}</p>}<CmsBlocks blocks={post.blocks}/></article><RelatedPosts currentSlug={post.slug} currentTitle={post.title} locale={locale}/></div></MaestroInfo>; }
