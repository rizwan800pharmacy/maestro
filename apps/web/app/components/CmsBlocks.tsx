import Link from 'next/link';
import { ArrowRight } from 'lucide-react';
import type { CmsBlock } from '../lib/cms';
import { CmsLeadForm } from './CmsLeadForm';

const text = (value: unknown, fallback = '') => typeof value === 'string' ? value : fallback;
const list = (value: unknown) => Array.isArray(value) ? value : [];

export function CmsBlocks({ blocks }: { blocks: CmsBlock[] }) {
  return <div className="cms-blocks">{blocks.map((block, index) => {
    const data = block.data;
    if (block.type === 'hero') return <section className="cms-hero" key={index}><span className="kicker">{text(data.eyebrow, 'MAESTRO')}</span><h1>{text(data.heading)}</h1><p>{text(data.body)}</p>{text(data.cta_url) && <Link className="button primary" href={text(data.cta_url)}>{text(data.cta_label, 'Learn more')} <ArrowRight size={17}/></Link>}</section>;
    if (block.type === 'rich_text') return <section className="content-section cms-rich-text" key={index}><h2>{text(data.heading)}</h2>{text(data.content).split('\n').filter(Boolean).map((paragraph, item) => <p key={item}>{paragraph}</p>)}</section>;
    if (block.type === 'image_text') return <section className="split-story" key={index}>{text(data.image_url) && <img src={text(data.image_url)} alt={text(data.alt_text)}/>}<div><span className="kicker">{text(data.eyebrow)}</span><h2>{text(data.heading)}</h2><p>{text(data.body)}</p></div></section>;
    if (block.type === 'cards') return <section className="content-section cms-card-grid" key={index}>{list(data.items).map((item, itemIndex) => { const card = item as Record<string, unknown>; return <article key={itemIndex}><h3>{text(card.title)}</h3><p>{text(card.text)}</p></article>; })}</section>;
    if (block.type === 'statistics') return <section className="content-section cms-stats" key={index}>{list(data.items).map((item, itemIndex) => { const stat = item as Record<string, unknown>; return <article key={itemIndex}><strong>{text(stat.value)}</strong><span>{text(stat.label)}</span></article>; })}</section>;
    if (block.type === 'faq') return <section className="content-section faq-list" key={index}>{list(data.items).map((item, itemIndex) => { const faq = item as Record<string, unknown>; return <details key={itemIndex}><summary>{text(faq.question)}<span>+</span></summary><p>{text(faq.answer)}</p></details>; })}</section>;
    if (block.type === 'cta') return <section className="cta-band" key={index}><div><span className="kicker">{text(data.eyebrow, 'NEXT STEP')}</span><h2>{text(data.heading)}</h2><p>{text(data.body)}</p></div><Link className="button primary" href={text(data.url, '/contact')}>{text(data.label, 'Talk to our team')} <ArrowRight size={18}/></Link></section>;
    if (block.type === 'video') return <section className="content-section cms-video" key={index}><h2>{text(data.heading)}</h2><video controls poster={text(data.poster_url) || undefined}><source src={text(data.video_url)}/></video></section>;
    if (block.type === 'form') return <section className="content-section" key={index}><CmsLeadForm slug={text(data.form_slug)}/></section>;
    return null;
  })}</div>;
}
