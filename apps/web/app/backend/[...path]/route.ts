import type { NextRequest } from 'next/server';

const upstream = () => (process.env.CMS_API_URL ?? 'http://127.0.0.1:8000').replace(/\/$/, '');

async function proxy(request: NextRequest, context: { params: Promise<{ path: string[] }> }) {
  const { path } = await context.params;
  const url = new URL(`/${path.join('/')}`, upstream());
  url.search = request.nextUrl.search;
  const headers = new Headers();
  for (const name of ['authorization', 'content-type', 'accept', 'range', 'if-range', 'x-organization-id', 'x-request-id', 'x-maestro-channel', 'x-maestro-platform']) {
    const value = request.headers.get(name);
    if (value) headers.set(name, value);
  }
  const linkedinCallback = path.join('/') === 'api/v1/integrations/linkedin/callback';
  const linkedinStart = path.join('/') === 'api/v1/admin/social/linkedin/authorize';
  if (linkedinCallback) {
    const state = request.cookies.get('logisti_linkedin_state')?.value;
    if (state) headers.set('cookie', `logisti_linkedin_state=${state}`);
  }
  const response = await fetch(url, {
    method: request.method,
    headers,
    body: ['GET', 'HEAD'].includes(request.method) ? undefined : await request.arrayBuffer(),
    cache: 'no-store',
    redirect: linkedinCallback ? 'manual' : 'follow',
  });
  const outgoing = new Headers();
  for (const name of ['content-type', 'content-disposition', 'content-range', 'accept-ranges', 'cache-control', 'x-content-type-options']) {
    const value = response.headers.get(name);
    if (value) outgoing.set(name, value);
  }
  if (response.headers.get('content-type')?.startsWith('video/') && !response.headers.has('content-encoding')) {
    for (const name of ['content-length', 'cache-control']) { const value = response.headers.get(name); if (value) outgoing.set(name, value); }
  }
  if (linkedinCallback || linkedinStart) {
    const cookies = response.headers.getSetCookie();
    for (const cookie of cookies) if (cookie.startsWith('logisti_linkedin_state=')) outgoing.append('set-cookie', cookie);
    const location = response.headers.get('location');
    if (linkedinCallback && location) outgoing.set('location', location);
    outgoing.set('cache-control', 'no-store');
    outgoing.set('referrer-policy', 'no-referrer');
  }
  return new Response(response.body, { status: response.status, headers: outgoing });
}

export const dynamic = 'force-dynamic';
export const GET = proxy;
export const POST = proxy;
export const PUT = proxy;
export const PATCH = proxy;
export const DELETE = proxy;
