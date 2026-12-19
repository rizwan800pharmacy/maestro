'use client';
import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import { ArrowLeft, Check, Send } from 'lucide-react';

type Variant = { body: string; link_url?: string | null; status: string; regional_targeting?: { mode: string; countries: string[]; cities?:string[]; locales?:string[] } | null; account?: { name: string; provider: string }; media?: { public_id: string; source_url?: string | null; mime_type?:string } | null };
type Post = { public_id: string; title: string; status: string; scheduled_at?: string | null; whatsapp_cta_enabled?: boolean; whatsapp_cta_message?: string | null; whatsapp_cta_phone?: string | null; options_configured?: boolean; suggested_website?: string; suggested_whatsapp_phone?: string; suggested_whatsapp_message?: string; variants: Variant[] };
type Session = { token: string; organization: { id: string; name: string } };

export default function SocialPostDetailPage() {
  const [post, setPost] = useState<Post | null>(null);
  const [session, setSession] = useState<Session | null>(null);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');
  const [busy, setBusy] = useState(false);
  const [website, setWebsite] = useState('');
  const [whatsapp, setWhatsapp] = useState(false);
  const [message, setMessage] = useState('');
  const [phone, setPhone] = useState('');
  const [globalConfirmed, setGlobalConfirmed] = useState(false);
  const [schedule, setSchedule] = useState('');

  const load = useCallback(async (current: Session, id: string) => {
    const response = await fetch('/backend/api/v1/admin/social/posts', { headers: { Accept: 'application/json', Authorization: `Bearer ${current.token}`, 'X-Organization-ID': current.organization.id } });
    const payload = await response.json();
    if (!response.ok) throw new Error(payload.message || 'Unable to load post.');
    const found = (payload.data || []).find((item: Post) => item.public_id === id);
    if (!found) throw new Error('Post not found.');
    setPost(found);
    if (found.scheduled_at) { const time = new Date(found.scheduled_at); setSchedule(new Date(time.getTime() - time.getTimezoneOffset() * 60000).toISOString().slice(0, 16)); }
    const suggest = !found.options_configured && !found.variants[0]?.link_url && !found.whatsapp_cta_enabled && !found.whatsapp_cta_message && !found.whatsapp_cta_phone;
    setWebsite(suggest ? found.suggested_website || '' : found.variants[0]?.link_url || '');
    setWhatsapp(suggest || !!found.whatsapp_cta_enabled);
    setMessage(suggest ? found.suggested_whatsapp_message || '' : found.whatsapp_cta_message || '');
    setPhone(suggest ? found.suggested_whatsapp_phone || '' : found.whatsapp_cta_phone || '');
  }, []);

  useEffect(() => {
    const id = location.pathname.split('/').filter(Boolean).pop();
    const raw = sessionStorage.getItem('logisti-cms-session');
    const current = raw ? JSON.parse(raw) as Session : null;
    if (!current || !id) { setError('Sign in to administration.'); return; }
    setSession(current);
    load(current, id).catch((reason) => setError(reason instanceof Error ? reason.message : 'Unable to load post.'));
  }, [load]);

  async function transition(action: 'approve' | 'publish' | 'schedule') {
    if (!session || !post) return;
    setBusy(true); setError(''); setNotice('');
    try {
      const body = action === 'schedule' ? {scheduled_at: new Date(schedule).toISOString(), instagram_global_confirmed:globalConfirmed} : {instagram_global_confirmed:globalConfirmed};
      const response = await fetch(`/backend/api/v1/admin/social/posts/${post.public_id}/${action}`, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${session.token}`, 'X-Organization-ID': session.organization.id }, body: JSON.stringify(body) });
      const payload = await response.json();
      if (!response.ok) throw new Error(Object.values(payload.errors || {}).flat().join(' ') || payload.message || `Unable to ${action} post.`);
      await load(session, post.public_id);
      setNotice(action === 'approve' ? 'Draft approved. Review the content, then select Publish.' : action === 'schedule' ? 'Post scheduled.' : 'Publish request completed. Check each account status below.');
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : `Unable to ${action} post.`);
      await load(session, post.public_id).catch(() => {});
    } finally { setBusy(false); }
  }

  async function saveOptions(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!session || !post) return;
    setBusy(true); setError(''); setNotice('');
    try {
      const response = await fetch(`/backend/api/v1/admin/social/posts/${post.public_id}`, {method:'PATCH', headers:{Accept:'application/json','Content-Type':'application/json',Authorization:`Bearer ${session.token}`,'X-Organization-ID':session.organization.id}, body:JSON.stringify({link_url:website || null, whatsapp_cta_enabled:whatsapp, whatsapp_cta_message:message || null, whatsapp_cta_phone:phone || null})});
      const payload = await response.json();
      if (!response.ok) throw new Error(Object.values(payload.errors || {}).flat().join(' ') || payload.message || 'Could not save options.');
      await load(session, post.public_id); setNotice('Website and WhatsApp options saved.');
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Could not save options.'); }
    finally { setBusy(false); }
  }

  if (!post) return <main className="cms-admin-login"><p>{error || 'Loading post…'}</p><Link className="button secondary" href="/admin/social">Back to social publishing</Link></main>;
  const optionsChanged = website !== (post.variants[0]?.link_url || '') || whatsapp !== !!post.whatsapp_cta_enabled || message !== (post.whatsapp_cta_message || '') || phone !== (post.whatsapp_cta_phone || '');
  const regionalInstagram = post.variants.some(v => v.account?.provider === 'instagram' && !!v.regional_targeting);
  return <main className="cms-admin"><section><header><div><small>{session?.organization.name || 'Maestro Rent a Car'}</small><b>Social post details</b></div><Link href="/admin/social"><ArrowLeft size={16}/>Social publishing</Link></header><div className="cms-admin-body">
    <div className="cms-list-header"><div><span className="kicker">PUBLISHING REVIEW</span><h1>{post.title}</h1><p>Review the media, content and destinations before publishing.</p>{optionsChanged && <p>Save your website and WhatsApp options before approving.</p>}</div><div className="button-row"><span className={`badge ${post.status === 'published' ? 'green' : 'amber'}`}>{post.status}</span>{post.status === 'draft' && <button type="button" className="button secondary" disabled={busy || optionsChanged} onClick={() => transition('approve')}><Check size={16}/>Approve</button>}{['approved', 'scheduled', 'failed'].includes(post.status) && <button type="button" className="button primary" disabled={busy || (regionalInstagram && !globalConfirmed)} onClick={() => transition('publish')}><Send size={16}/>{busy ? 'Publishing…' : post.status === 'failed' ? 'Retry publishing' : 'Publish now'}</button>}</div></div>
    {error && <div className="cms-notice" role="alert">{error}</div>}{notice && <div className="cms-notice" role="status">{notice}</div>}
    {post.status === 'failed' && <div className="cms-notice">Check your social account before retrying. If a provider accepted a post but its response was lost, retrying may publish it twice.</div>}
    {regionalInstagram && <div className="cms-notice"><p>Instagram organic posts cannot be restricted to a specific country. This post may be visible to audiences worldwide.</p><label><input type="checkbox" checked={globalConfirmed} onChange={e=>setGlobalConfirmed(e.target.checked)}/> I understand and confirm worldwide visibility.</label></div>}
    {post.status === 'approved' && <section className="account-panel"><h2>Schedule post</h2><p>Choose a date and time in your device’s timezone.</p><input type="datetime-local" value={schedule} onChange={e=>setSchedule(e.target.value)}/><button type="button" className="button secondary" disabled={busy || !schedule || (regionalInstagram && !globalConfirmed)} onClick={()=>transition('schedule')}>Schedule</button></section>}
    {post.status === 'draft' && <form className="account-panel" onSubmit={saveOptions} style={{marginBottom: 20}}><h2>Website and WhatsApp</h2><p>Suggested details are filled in for this post. You can change them before saving and approving.</p><div className="campaign-form-grid"><label className="campaign-form-wide">Website link<input type="url" value={website} onChange={event=>setWebsite(event.target.value)} placeholder="https://logisti.omniservex.com/warehouses" /></label><label style={{display:'flex', alignItems:'center', gap:10}}><input type="checkbox" style={{width:18,height:18,flex:'none'}} checked={whatsapp} onChange={event=>setWhatsapp(event.target.checked)} />Include WhatsApp contact</label>{whatsapp && <><label>Business phone (optional; uses the configured number)<input value={phone} onChange={event=>setPhone(event.target.value)} placeholder="15551740914" /></label><label className="campaign-form-wide">Prefilled WhatsApp message<textarea rows={3} value={message} onChange={event=>setMessage(event.target.value)} placeholder="Hello, I am interested in warehouse space." /></label></>}</div><button type="submit" className="button secondary" disabled={busy}>Save options</button><p>A post reference is automatically included in the Facebook WhatsApp message. Instagram visitors use the profile contact button; caption links are not clickable.</p></form>}
    <div className="social-variant-list">{post.variants.map((variant, index) => <section className="account-panel" key={`${variant.account?.name}-${index}`}><div className="panel-title"><div><h2>{variant.account?.name || 'Social account'}</h2><p>{variant.account?.provider || 'Provider'} · {variant.status}</p></div></div>{variant.media && (variant.media.mime_type === 'video/mp4' ? <video controls src={variant.media.source_url || `/backend/api/v1/media/${encodeURIComponent(variant.media.public_id)}/file`} style={{width:'100%',maxWidth:360,borderRadius:8}}/> : <img src={variant.media.source_url || `/backend/api/v1/media/${encodeURIComponent(variant.media.public_id)}/file`} alt="Post image" style={{width:'100%', maxWidth:360, height:'auto', borderRadius:8}} />)}<p className="social-post-copy">{variant.body}</p>{variant.link_url ? <p>Website: <a href={variant.link_url} target="_blank" rel="noreferrer">{variant.link_url}</a></p> : <p>No website link attached.</p>}<p>{post.whatsapp_cta_enabled ? 'WhatsApp contact enabled.' : 'No WhatsApp contact link configured for this post.'}</p>{variant.regional_targeting && <p>Markets: {variant.regional_targeting.countries.join(', ')}{variant.regional_targeting.cities?.length ? ` · ${variant.regional_targeting.cities.length} selected cities` : ''}{variant.regional_targeting.locales?.length ? ` · ${variant.regional_targeting.locales.length} language preferences` : ''} · {variant.account?.provider === 'instagram' ? 'Worldwide visibility' : variant.regional_targeting.mode === 'restriction' ? 'Audience restriction' : 'Audience preference — others may also see it'}</p>}{variant.account?.provider === 'instagram' && <p>Instagram captions do not contain clickable website links.</p>}</section>)}</div>
  </div></section></main>;
}
