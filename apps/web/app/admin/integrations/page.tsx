'use client';

import { FormEvent, useEffect, useState } from 'react';
import Link from 'next/link';
import { ArrowLeft, Globe, MessageCircle, Save } from 'lucide-react';

type Session = { token: string; organization: { id: string; name: string } };
type Integrations = { whatsapp_panel_url: string; whatsapp_business_phone: string; public_app_url: string };

export default function IntegrationsPage() {
  const [session, setSession] = useState<Session | null>(null);
  const [value, setValue] = useState<Integrations>({ whatsapp_panel_url: '', whatsapp_business_phone: '', public_app_url: '' });
  const [busy, setBusy] = useState(false);
  const [notice, setNotice] = useState('');

  useEffect(() => {
    const raw = sessionStorage.getItem('logisti-cms-session');
    if (raw) setSession(JSON.parse(raw));
  }, []);

  useEffect(() => {
    if (!session) return;
    fetch('/backend/api/v1/admin/settings', { headers: { Accept: 'application/json', Authorization: `Bearer ${session.token}`, 'X-Organization-ID': session.organization.id } })
      .then(r => r.json()).then(r => setValue(r.data?.integrations?.channels ?? value)).catch(() => setNotice('Unable to load integration settings.'));
  }, [session]);

  async function save(e: FormEvent) {
    e.preventDefault(); setBusy(true); setNotice('');
    try {
      const r = await fetch('/backend/api/v1/admin/settings', { method: 'PUT', headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${session?.token}`, 'X-Organization-ID': session?.organization.id ?? '' }, body: JSON.stringify({ integrations: value }) });
      const data = await r.json(); if (!r.ok) throw new Error(data.message ?? 'Unable to save settings.');
      setValue(data.data?.integrations?.channels ?? value); setNotice('Public integration settings saved.');
    } catch (error) { setNotice(error instanceof Error ? error.message : 'Unable to save settings.'); } finally { setBusy(false); }
  }

  if (!session) return <main className="cms-admin-login"><Link className="button primary" href="/admin/cms">Sign in to administration</Link></main>;
  return <main className="cms-admin"><aside><Link href="/?view=admin" className="logo-button"><img src="/assets/logo.png" alt="LOGISTI" /></Link><span className="workspace-label">ADMIN WORKSPACE</span><Link className="cms-side-link" href="/admin/cms"><ArrowLeft size={18} />CMS & marketing</Link><Link className="cms-side-link" href="/admin/warehouses"><Globe size={18} />Warehouses</Link><button className="selected"><MessageCircle size={18} />Integrations</button></aside><section><header><div><small>{session.organization.name}</small><b>Public integrations</b></div><Link href="/admin/cms"><ArrowLeft size={17} />CMS</Link></header><div className="cms-admin-body"><div className="cms-list-header"><div><span className="kicker">CHANNEL CONFIGURATION</span><h1>WhatsApp & public links</h1><p>These URLs are used by social posts, warehouse shares and campaign CTAs. Keep them on HTTPS in production.</p></div></div>{notice && <div className="cms-notice">{notice}</div>}<form className="settings-form" onSubmit={save}><fieldset><legend>WhatsApp support panel</legend><p>Social posts use the business phone to create a WhatsApp chat link with a prefilled message. The support panel URL is for staff access.</p><label>Support panel URL<input type="url" value={value.whatsapp_panel_url} onChange={e => setValue({ ...value, whatsapp_panel_url: e.target.value })} placeholder="https://support.logisti.ae/inbox" /></label><label>Business phone number<input value={value.whatsapp_business_phone} onChange={e => setValue({ ...value, whatsapp_business_phone: e.target.value })} placeholder="971501234567" /></label></fieldset><fieldset><legend>Public LOGISTI website</legend><p>Used when generating public warehouse and campaign links. Do not use localhost on the VPS.</p><label>Public app URL<input type="url" value={value.public_app_url} onChange={e => setValue({ ...value, public_app_url: e.target.value })} placeholder="https://logisti.ae" /></label></fieldset><button className="button primary" disabled={busy}><Save size={17} />{busy ? 'Saving…' : 'Save settings'}</button></form></div></section></main>;
}
