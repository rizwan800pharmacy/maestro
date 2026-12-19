'use client';

import { useCallback, useEffect, useState } from 'react';
import Link from 'next/link';
import { Eye, Plus, RefreshCw } from 'lucide-react';

type FormRecord = { public_id: string; name: string; slug: string; status: string; current_version: number; leads_count?: number; campaign?: { name: string; slug: string } };
type Session = { token: string; organization: { id: string; name: string } };

export default function MarketingFormsPage() {
  const [session, setSession] = useState<Session | null>(null); const [items, setItems] = useState<FormRecord[]>([]); const [notice, setNotice] = useState(''); const [busy, setBusy] = useState(false);
  const load = useCallback(async (current: Session) => { setBusy(true); try { const response = await fetch('/backend/api/v1/admin/marketing/forms', { headers: { Accept: 'application/json', Authorization: `Bearer ${current.token}`, 'X-Organization-ID': current.organization.id } }); const payload = await response.json(); if (!response.ok) throw new Error(payload.message || 'Unable to load forms.'); setItems(payload.data || []); } catch (error) { setNotice(error instanceof Error ? error.message : 'Unable to load forms.'); } finally { setBusy(false); } }, []);
  useEffect(() => { const raw = sessionStorage.getItem('logisti-cms-session'); if (!raw) return; const current = JSON.parse(raw) as Session; setSession(current); void load(current); }, [load]);
  if (!session) return <main className="cms-admin-login"><Link className="button primary" href="/admin/cms">Sign in to administration</Link></main>;
  return <main className="cms-admin"><section><header><div><small>{session.organization.name}</small><b>Marketing forms</b></div><Link href="/admin">Administration</Link></header><div className="cms-admin-body"><div className="cms-list-header"><div><span className="kicker">LEAD CAPTURE</span><h1>Marketing forms</h1><p>Capture consented enquiries and connect every submission to a campaign and CRM lead.</p></div><Link className="button primary" href="/admin/marketing/forms/create"><Plus size={16}/>Create form</Link></div>{notice && <div className="cms-notice">{notice}</div>}<div className="cms-table-card"><div className="campaign-list-toolbar"><span className="table-toolbar-title">Published and draft forms</span><button className="button secondary" onClick={() => void load(session)} disabled={busy}><RefreshCw size={16}/>Refresh</button></div><table><thead><tr><th>Form</th><th>Campaign</th><th>Version</th><th>Leads</th><th>Status</th><th>Actions</th></tr></thead><tbody>{items.map((item) => <tr key={item.public_id}><td><b>{item.name}</b><small>{item.slug}</small></td><td>{item.campaign?.name || 'Unassigned'}</td><td>v{item.current_version}</td><td>{item.leads_count ?? 0}</td><td><span className={`badge ${item.status === 'published' ? 'green' : 'amber'}`}>{item.status}</span></td><td><div className="row-actions"><Link title="Open public form" href={`/forms/${item.slug}`} target="_blank"><Eye size={16}/></Link></div></td></tr>)}{items.length === 0 && <tr><td colSpan={6} className="empty-table-state">No marketing forms yet.</td></tr>}</tbody></table></div></div></section></main>;
}
