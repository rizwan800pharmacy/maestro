export type CmsBlock = {
  type: 'hero' | 'rich_text' | 'image_text' | 'cards' | 'statistics' | 'faq' | 'cta' | 'video' | 'logo_rail' | 'warehouse_search' | 'form' | 'related_posts';
  data: Record<string, unknown>;
};

export type CmsContent = {
  page_id: string;
  version_id: number;
  version: number;
  locale: 'en' | 'ar';
  title: string;
  slug: string;
  excerpt: string | null;
  blocks: CmsBlock[];
  seo: { title?: string; description?: string; robots?: string; canonical_url?: string; image?: string };
  published: boolean;
  updated_at: string;
};

type Paginated<T> = { data: T[]; current_page: number; last_page: number };

const apiBase = () => (process.env.CMS_API_URL ?? process.env.NEXT_PUBLIC_API_URL ?? 'http://127.0.0.1:8000').replace(/\/$/, '');

async function cmsFetch<T>(path: string): Promise<T | null> {
  try {
    const response = await fetch(`${apiBase()}/api/v1${path}`, { next: { revalidate: 60, tags: ['cms-content'] } });
    if (!response.ok) return null;
    return (await response.json()) as T;
  } catch {
    return null;
  }
}

export async function getCmsPage(locale: string, slug: string): Promise<CmsContent | null> {
  const result = await cmsFetch<{ data: CmsContent }>(`/content/pages/${encodeURIComponent(locale)}/${encodeURIComponent(slug)}`);
  return result?.data ?? null;
}

export async function getCmsPosts(locale = 'en'): Promise<CmsContent[]> {
  const result = await cmsFetch<Paginated<CmsContent>>(`/content/posts/${encodeURIComponent(locale)}`);
  return result?.data ?? [];
}

export async function getCmsPost(locale: string, slug: string): Promise<CmsContent | null> {
  const result = await cmsFetch<{ data: CmsContent }>(`/content/posts/${encodeURIComponent(locale)}/${encodeURIComponent(slug)}`);
  return result?.data ?? null;
}
