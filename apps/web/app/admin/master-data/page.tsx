'use client';

import Link from 'next/link';
import { FormEvent, useCallback, useEffect, useMemo, useState } from 'react';
import { ArrowLeft, Database, Pencil, Plus, RefreshCw, Search, X } from 'lucide-react';

type Organization = { id: string; name: string };
type Option = { id: string; group: string; key: string; label: string; active: boolean; sort_order: number };

const groups: Array<[string, string]> = [
  ['storage_type', 'Storage formats'], ['operation_type', 'Operating models'], ['storage_category', 'Storage categories'],
  ['carrier_type', 'Carrier and load types'], ['service', 'Operational services'], ['rate_period', 'Billing periods'],
  ['price_unit', 'Price units'], ['area_unit', 'Area units'], ['height_unit', 'Height units'], ['country', 'Countries'], ['city', 'Cities by country'], ['emirate', 'States / regions'],
];

export default function WarehouseMasterDataPage() {
  const [token, setToken] = useState('');
  const [organization, setOrganization] = useState<Organization | null>(null);
  const [data, setData] = useState<Record<string, Option[]>>({});
  const [selectedGroup, setSelectedGroup] = useState('storage_type');
  const [query, setQuery] = useState('');
  const [editing, setEditing] = useState<Option | null | undefined>();
  const [busy, setBusy] = useState(false);
  const [notice, setNotice] = useState('');

  const api = useCallback(async (path: string, init: RequestInit = {}) => {
    const headers = new Headers({ Accept: 'application/json', 'Content-Type': 'application/json' });
    if (token) headers.set('Authorization', `Bearer ${token}`);
    if (organization) headers.set('X-Organization-ID', organization.id);
    const response = await fetch(`/backend/api/v1${path}`, { ...init, headers });
    const payload = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(Object.values(payload.errors ?? {}).flat().join(' ') || payload.message || 'Request failed.');
    return payload;
  }, [organization, token]);

  const load = useCallback(async () => {
    if (!token || !organization) return;
    setBusy(true);
    try {
      const payload = await api('/admin/warehouse-options');
      setData(payload.data ?? {});
    } catch (error) {
      setNotice(error instanceof Error ? error.message : 'Unable to load master data.');
    } finally {
      setBusy(false);
    }
  }, [api, organization, token]);

  useEffect(() => {
    const saved = sessionStorage.getItem('logisti-cms-session');
    if (saved) {
      const session = JSON.parse(saved);
      setToken(session.token);
      setOrganization(session.organization);
    }
  }, []);
  useEffect(() => { void load(); }, [load]);

  const items = useMemo(() => (data[selectedGroup] ?? []).filter(item => `${item.label} ${item.key}`.toLowerCase().includes(query.toLowerCase())), [data, query, selectedGroup]);
  const selectedLabel = groups.find(([key]) => key === selectedGroup)?.[1] ?? 'Options';

  async function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setBusy(true);
    setNotice('');
    const form = new FormData(event.currentTarget);
    const body = { group: form.get('group'), key: form.get('key'), label: form.get('label'), sort_order: Number(form.get('sort_order') || 0), active: form.get('active') === 'on' };
    try {
      if (editing) await api(`/admin/warehouse-options/${editing.id}`, { method: 'PUT', body: JSON.stringify({ label: body.label, sort_order: body.sort_order, active: body.active }) });
      else await api('/admin/warehouse-options', { method: 'POST', body: JSON.stringify(body) });
      setEditing(undefined);
      setNotice(editing ? 'Option updated.' : 'Option created.');
      await load();
    } catch (error) {
      setNotice(error instanceof Error ? error.message : 'Unable to save option.');
    } finally {
      setBusy(false);
    }
  }

  async function toggle(item: Option) {
    setBusy(true);
    try {
      await api(`/admin/warehouse-options/${item.id}`, { method: 'PUT', body: JSON.stringify({ label: item.label, sort_order: item.sort_order, active: !item.active }) });
      setNotice(`${item.label} ${item.active ? 'disabled' : 'enabled'}.`);
      await load();
    } catch (error) {
      setNotice(error instanceof Error ? error.message : 'Unable to update option.');
    } finally {
      setBusy(false);
    }
  }

  if (!token || !organization) return <main className="cms-admin-login"><Link className="button primary" href="/admin/cms">Sign in to administration</Link></main>;

  return <main className="cms-admin"><aside><Link href="/?view=admin" className="logo-button"><img src="/assets/logo.png" alt="LOGISTI" /></Link><span className="workspace-label">ADMIN WORKSPACE</span><Link className="cms-side-link" href="/?view=admin"><ArrowLeft size={18} />Overview</Link><Link className="cms-side-link" href="/admin/warehouses">Warehouses</Link><button className="selected"><Database size={18} />Master data</button></aside><section><header><div><small>{organization.name}</small><b>Warehouse master data</b></div><Link href="/?view=admin"><ArrowLeft size={17} />Operations</Link></header><div className="cms-admin-body">
    <div className="cms-list-header"><div><span className="kicker">PLATFORM CONFIGURATION</span><h1>Warehouse dropdown options</h1><p>Add, order or disable the values used by supplier warehouse forms. Keys remain fixed after creation to protect saved records.</p></div><button className="button primary" onClick={() => setEditing(null)}><Plus size={17} />Add option</button></div>
    {notice && <div className="cms-notice">{notice}</div>}
    <div className="master-data-tabs">{groups.map(([key, label]) => <button key={key} className={selectedGroup === key ? 'selected' : ''} onClick={() => { setSelectedGroup(key); setQuery(''); }}>{label}<small>{data[key]?.length ?? 0}</small></button>)}</div>
    <div className="cms-list-toolbar"><label><Search size={17} /><input value={query} onChange={event => setQuery(event.target.value)} placeholder={`Search ${selectedLabel.toLowerCase()}…`} /></label><button className="button secondary" disabled={busy} onClick={() => void load()}><RefreshCw size={16} />Refresh</button></div>
    <div className="cms-table-card"><table><thead><tr><th>{selectedLabel}</th><th>Stable key</th><th>Order</th><th>Status</th><th>Actions</th></tr></thead><tbody>{items.map(item => <tr key={item.id}><td><b>{item.label}</b></td><td><code>{item.key}</code></td><td>{item.sort_order}</td><td><span className={`badge ${item.active ? 'green' : 'amber'}`}>{item.active ? 'Active' : 'Disabled'}</span></td><td><div className="row-actions"><button title="Edit" onClick={() => setEditing(item)}><Pencil size={16} /></button><button className="master-data-toggle" onClick={() => void toggle(item)}>{item.active ? 'Disable' : 'Enable'}</button></div></td></tr>)}</tbody></table>{!items.length && <div className="cms-empty"><Database /><b>No options found</b><p>Add an option or change the search.</p></div>}</div>
    {editing !== undefined && <div className="cms-drawer-backdrop" onMouseDown={event => { if (event.target === event.currentTarget) setEditing(undefined); }}><aside className="cms-drawer"><header><div><span className="kicker">MASTER DATA</span><h2>{editing ? 'Edit option' : 'Add option'}</h2></div><button onClick={() => setEditing(undefined)}><X /></button></header><form className="cms-drawer-form" onSubmit={save}><label>Option group<select name="group" defaultValue={editing?.group ?? selectedGroup} disabled={Boolean(editing)}>{groups.map(([key, label]) => <option key={key} value={key}>{label}</option>)}</select></label><label>Stable key<input name="key" defaultValue={editing?.key ?? ''} disabled={Boolean(editing)} required pattern="[a-z0-9_]+" placeholder="custom_option" /><small>Lowercase letters, numbers and underscores only.</small></label><label>Display label<input name="label" defaultValue={editing?.label ?? ''} required maxLength={160} placeholder="Custom option" /></label><label>Display order<input name="sort_order" type="number" min="0" defaultValue={editing?.sort_order ?? 0} required /></label><label className="warehouse-toggle"><input name="active" type="checkbox" defaultChecked={editing?.active ?? true} /><span>Available for new selections</span></label><button className="button primary" disabled={busy}>{busy ? 'Saving…' : 'Save option'}</button></form></aside></div>}
  </div></section></main>;
}
