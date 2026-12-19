'use client';

import { FormEvent, useEffect, useState } from 'react';
import Link from 'next/link';
import { ArrowLeft, Save } from 'lucide-react';
import { AiPostAssistant } from '../../../components/AiPostAssistant';

type Account = { public_id: string; provider: string; name: string };
type MediaAsset = { id: string; url: string; source_url?: string | null; original_name: string; mime_type: string; width?: number | null; height?: number | null; size_bytes?: number | null };
type Session = { token: string; organization: { id: string; name: string } };

export default function CreateSocialPostPage() {
  const [session, setSession] = useState<Session | null>(null);
  const [body, setBody] = useState('');
  const [accounts, setAccounts] = useState<Account[]>([]);
  const [mediaAssets, setMediaAssets] = useState<MediaAsset[]>([]);
  const [provider, setProvider] = useState('');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    const raw = sessionStorage.getItem('logisti-cms-session');
    const session = raw ? JSON.parse(raw) as Session : null;
    if (!session) { setError('Sign in to administration.'); return; }
    setSession(session);
    const headers = { Accept: 'application/json', Authorization: `Bearer ${session.token}`, 'X-Organization-ID': session.organization.id };
    Promise.all([
      fetch('/backend/api/v1/admin/social/accounts', { headers }),
      fetch('/backend/api/v1/admin/cms/media?per_page=100', { headers }),
    ]).then(async ([accountsResponse, mediaResponse]) => {
      const accountsPayload = await accountsResponse.json();
      const mediaPayload = await mediaResponse.json();
      if (!accountsResponse.ok) throw new Error(accountsPayload.message || 'Unable to load accounts.');
      if (!mediaResponse.ok) throw new Error(mediaPayload.message || 'Unable to load media library.');
      setAccounts(accountsPayload.data || []);
      setMediaAssets((mediaPayload.data || []).filter((asset: MediaAsset) => asset.mime_type?.startsWith('image/')));
    }).catch((reason) => setError(reason instanceof Error ? reason.message : 'Unable to load publishing data.'));
  }, []);

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault(); setError('');
    const values = Object.fromEntries(new FormData(event.currentTarget));
    const selectedAccount = accounts.find((account) => account.public_id === values.account_id);
    const selectedMedia = mediaAssets.find((asset) => asset.id === values.media_id);
    const selectedMediaUrl = selectedMedia?.source_url || selectedMedia?.url || '';
    if (selectedAccount?.provider === 'instagram' && !values.media_id) { setError('Instagram publishing requires an image from the media library.'); return; }
    if (selectedAccount?.provider === 'instagram' && !/^https:\/\//i.test(selectedMediaUrl)) { setError('Instagram publishing requires an image with a public HTTPS URL. Upload the image to CMS → Media and select it again.'); return; }
    setBusy(true);
    const session = JSON.parse(sessionStorage.getItem('logisti-cms-session') || 'null') as Session | null;
    if (!session) { setError('Sign in to administration.'); setBusy(false); return; }
    try {
      const response = await fetch('/backend/api/v1/admin/social/posts', {
        method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${session.token}`, 'X-Organization-ID': session.organization.id },
        body: JSON.stringify({ title: values.title, whatsapp_cta_enabled: values.whatsapp_cta_enabled === 'on', whatsapp_cta_label: values.whatsapp_cta_label || null, whatsapp_cta_message: values.whatsapp_cta_message || null, whatsapp_cta_phone: values.whatsapp_cta_phone || null, variants: [{ account_id: values.account_id, body: values.body, link_url: values.link_url || null, media_id: values.media_id || null }] }),
      });
      const payload = await response.json();
      if (!response.ok) throw new Error(Object.values(payload.errors || {}).flat().join(' ') || payload.message || 'Unable to create post.');
      location.assign('/admin/social');
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Unable to create post.'); setBusy(false); }
  }

  return <main className="cms-admin"><section><header><div><small>Maestro Rent a Car</small><b>Create social post</b></div><Link href="/admin/social"><ArrowLeft size={16} />Social publishing</Link></header><div className="cms-admin-body"><div className="cms-list-header"><div><span className="kicker">MARKETING DISTRIBUTION</span><h1>Create social post</h1><p>Create a draft first. Approval and publishing remain separate audited actions.</p></div></div>{error && <div className="cms-notice">{error}</div>}<form className="campaign-editor-form" onSubmit={submit}>{session && <AiPostAssistant session={session} channel="social" social onApply={setBody} />}<section className="account-panel"><h2>Post content</h2><div className="campaign-form-grid"><label>Internal title<input name="title" required placeholder="Dubai weekend vehicle rental" /></label><label>Publishing account<select name="account_id" required disabled={!accounts.length} onChange={(event) => setProvider(accounts.find((account) => account.public_id === event.target.value)?.provider || '')}><option value="">{accounts.length ? 'Select account' : 'Connect an account first'}</option>{accounts.map((account) => <option key={account.public_id} value={account.public_id}>{account.name} · {account.provider}</option>)}</select></label><label>Media asset {provider === 'instagram' && <span className="field-hint">(required for Instagram)</span>}<select name="media_id"><option value="">No media (Facebook text/link only)</option>{mediaAssets.map((asset) => <option key={asset.id} value={asset.id}>{asset.original_name}{asset.width && asset.height ? ` · ${asset.width}×${asset.height}` : ''}</option>)}</select></label><div className="media-library-preview campaign-form-wide"><span className="field-hint">Select an image above. This is the exact asset sent to Instagram.</span><div className="media-preview-grid">{mediaAssets.slice(0, 8).map((asset) => <figure key={asset.id}><img src={asset.source_url || asset.url} alt={asset.original_name} loading="lazy" /><figcaption>{asset.original_name}</figcaption></figure>)}</div>{!mediaAssets.length && <p className="field-hint">No image assets found. Upload a vehicle image in CMS → Media first.</p>}</div><p className="field-hint campaign-form-wide">Instagram requires a JPEG, PNG or WebP image with a public HTTPS URL that Meta can reach. Localhost and private URLs cannot be published.</p><label className="campaign-form-wide">Post copy<textarea name="body" value={body} onChange={(event) => setBody(event.target.value)} rows={7} required placeholder="Write the approved-ready message…" /></label><label className="campaign-form-wide">Link URL<input name="link_url" type="url" placeholder="https://maestroren.omniservex.com/" /></label></div></section><section className="account-panel"><h2>WhatsApp call to action</h2><p>Facebook posts include a WhatsApp link with your prefilled message. Instagram posts direct customers to your profile WhatsApp button and website link; connect both in Instagram first.</p><label className="checkbox-row"><input type="checkbox" name="whatsapp_cta_enabled" /> Include WhatsApp contact</label><div className="campaign-form-grid"><label>Button label<input name="whatsapp_cta_label" defaultValue="Connect with WhatsApp" /></label><label>Business phone (optional)<input name="whatsapp_cta_phone" placeholder="971501234567" /></label><label className="campaign-form-wide">Prefilled message<textarea name="whatsapp_cta_message" rows={3} placeholder="Hello, I am interested in this vehicle." /></label></div></section><div className="form-actions"><Link className="button secondary" href="/admin/social">Cancel</Link><button className="button primary" disabled={busy || !accounts.length}><Save size={16} />{busy ? 'Saving…' : 'Save draft'}</button></div></form></div></section></main>;
}
