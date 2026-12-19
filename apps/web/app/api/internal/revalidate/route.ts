import { timingSafeEqual } from 'node:crypto';
import { revalidatePath, revalidateTag } from 'next/cache';
import { NextRequest, NextResponse } from 'next/server';

function validSecret(request: NextRequest): boolean {
  const expected = process.env.CMS_REVALIDATE_SECRET ?? '';
  const supplied = request.headers.get('authorization')?.replace(/^Bearer\s+/i, '') ?? '';
  if (!expected || expected.length !== supplied.length) return false;
  return timingSafeEqual(Buffer.from(expected), Buffer.from(supplied));
}

export async function POST(request: NextRequest) {
  if (!validSecret(request)) return NextResponse.json({ message: 'Unauthorized.' }, { status: 401 });
  const body = await request.json().catch(() => null) as { type?: string; locale?: string; slug?: string } | null;
  if (!body || !['page', 'landing_page', 'post'].includes(body.type ?? '') || !['en', 'ar'].includes(body.locale ?? '') || !/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(body.slug ?? '')) {
    return NextResponse.json({ message: 'Invalid publication payload.' }, { status: 422 });
  }
  revalidateTag('cms-content', 'max');
  if (body.type === 'post') {
    revalidatePath('/blog');
    revalidatePath(`/blog/${body.locale}/${body.slug}`);
  } else {
    revalidatePath(`/pages/${body.locale}/${body.slug}`);
  }
  return NextResponse.json({ revalidated: true, path: body.type === 'post' ? `/blog/${body.locale}/${body.slug}` : `/pages/${body.locale}/${body.slug}` });
}
