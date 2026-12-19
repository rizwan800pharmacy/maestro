'use client';
import { FormEvent, useEffect, useState } from 'react';
import Link from 'next/link';

type Session = { token: string; organization: { id: string } };
type Settings = { client_id: string | null; secret_configured: boolean; redirect_uri: string };
export default function LinkedInSettings() {
  const [session, setSession] = useState<Session | null>(null);
  const [settings, setSettings] = useState<Settings | null>(null);
  const [clientId, setClientId] = useState(''); const [secret, setSecret] = useState('');
  const [name, setName] = useState('Maestro LinkedIn'); const [pageId, setPageId] = useState('');
  const [error, setError] = useState(''); const [notice, setNotice] = useState(''); const [busy, setBusy] = useState(false);
  async function api(current: Session, path: string, init: RequestInit = {}) {
    const response = await fetch(`/backend/api/v1/admin/social/linkedin/${path}`, {...init, headers: {Accept:'application/json','Content-Type':'application/json',Authorization:`Bearer ${current.token}`,'X-Organization-ID':current.organization.id}, credentials:'same-origin'});
    const payload = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(Object.values(payload.errors || {}).flat().join(' ') || payload.message || 'Request failed.');
    return payload.data;
  }
  useEffect(() => {
    const raw = sessionStorage.getItem('logisti-cms-session');
    if (!raw) {setError('Sign in to administration.'); return;}
    const current = JSON.parse(raw) as Session; setSession(current);
    void api(current, 'settings').then((data: Settings) => {setSettings(data); setClientId(data.client_id || '');}).catch((reason: Error) => setError(reason.message));
  }, []);
  async function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault(); if (!session) return; setBusy(true); setError(''); setNotice('');
    try { const data = await api(session,'settings',{method:'PUT',body:JSON.stringify({client_id:clientId, client_secret:secret || null})}); setSettings(data); setSecret(''); setNotice('Application credentials saved securely.'); }
    catch (reason) {setError(reason instanceof Error ? reason.message : 'Unable to save settings.');} finally {setBusy(false);}
  }
  async function connect(event: FormEvent<HTMLFormElement>) {
    event.preventDefault(); if (!session) return; setBusy(true); setError('');
    try { const data = await api(session,'authorize',{method:'POST',body:JSON.stringify({name,organization_id:pageId})}); window.location.assign(data.authorization_url); }
    catch (reason) {setError(reason instanceof Error ? reason.message : 'Unable to start authorization.'); setBusy(false);}
  }
  return <main className="cms-admin"><section><header><div><small>Maestro Rent a Car</small><b>LinkedIn setup</b></div><Link href="/admin/social/accounts">← Social accounts</Link></header><div className="cms-admin-body"><div className="cms-list-header"><div><span className="kicker">SOCIAL INTEGRATION</span><h1>Connect LinkedIn</h1><p>First obtain Community Management API access from LinkedIn. A LinkedIn Page administrator must authorize the connection.</p></div></div>{error && <div className="cms-notice" role="alert">{error}</div>}{notice && <div className="cms-notice" role="status">{notice}</div>}<section className="account-panel"><h2>1. LinkedIn application</h2><p>Add this exact OAuth redirect URL in your LinkedIn app’s Auth settings:</p><p><code>{settings?.redirect_uri || 'Loading…'}</code></p><form className="campaign-editor-form" onSubmit={save}><label>Client ID<input value={clientId} onChange={e=>setClientId(e.target.value)} required autoComplete="off" /></label><label>Client secret<input type="password" value={secret} onChange={e=>setSecret(e.target.value)} required={!settings?.secret_configured} autoComplete="new-password" placeholder={settings?.secret_configured ? 'Saved; enter a new secret only to replace it' : 'Paste the LinkedIn client secret'} /></label><small>The secret is encrypted on the server and is never displayed again.</small><button className="button secondary" disabled={busy || !settings}>Save application settings</button></form></section><section className="account-panel" style={{marginTop:20}}><h2>2. Authorize the company page</h2><p>Enter the numeric LinkedIn organization ID, then sign in as an administrator of that page. The requested permissions are used to check page access and publish approved posts.</p><form className="campaign-editor-form" onSubmit={connect}><label>Account name<input value={name} onChange={e=>setName(e.target.value)} required maxLength={180}/></label><label>LinkedIn organization ID<input value={pageId} onChange={e=>setPageId(e.target.value)} required pattern="[0-9]+" inputMode="numeric" placeholder="Numeric company page ID"/></label><button className="button primary" disabled={busy || !settings?.secret_configured}>Connect with LinkedIn</button></form></section></div></section></main>;
}
