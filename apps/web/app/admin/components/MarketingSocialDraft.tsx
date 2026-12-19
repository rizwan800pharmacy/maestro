'use client';

import { FormEvent, useEffect, useState } from 'react';
import { createPortal } from 'react-dom';
import Link from 'next/link';
import { Share2, X } from 'lucide-react';

type Session = { token: string; organization: { id: string } };
type Account = { public_id: string; name: string; provider: string; status: string };

export function MarketingSocialDraft({ session, postId }: { session: Session; postId: string }) {
  const [open, setOpen] = useState(false);
  const [accounts, setAccounts] = useState<Account[]>([]);
  const [selected, setSelected] = useState<string[]>([]);
  const [link, setLink] = useState('');
  const [notice, setNotice] = useState('');
  const [socialId, setSocialId] = useState('');
  const [busy, setBusy] = useState(false);
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    if (!open) return;
    const controller = new AbortController();
    setLoading(true);
    fetch('/backend/api/v1/admin/social/accounts', { signal: controller.signal, headers: { Accept: 'application/json', Authorization: `Bearer ${session.token}`, 'X-Organization-ID': session.organization.id } })
      .then(async (response) => {
        const payload = await response.json();
        if (!response.ok) throw new Error(payload.message || 'Could not load social accounts.');
        setAccounts((payload.data || []).filter((account: Account) => account.status === 'active' && ['facebook', 'instagram'].includes(account.provider)));
      })
      .catch((error) => { if (error.name !== 'AbortError') setNotice(error.message || 'Could not load social accounts.'); })
      .finally(() => { if (!controller.signal.aborted) setLoading(false); });
    return () => controller.abort();
  }, [open, session]);

  async function create(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setBusy(true); setNotice('');
    try {
      const response = await fetch(`/backend/api/v1/admin/marketing/posts/${postId}/social-draft`, {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${session.token}`, 'X-Organization-ID': session.organization.id },
        body: JSON.stringify({ account_ids: selected, link_url: link || null }),
      });
      const payload = await response.json();
      if (!response.ok) throw new Error(Object.values(payload.errors || {}).flat().join(' ') || payload.message || 'Could not create social draft.');
      setSocialId(payload.data.public_id);
      setNotice('Social draft ready. Review and approve it before publishing.');
    } catch (error) { setNotice(error instanceof Error ? error.message : 'Could not create social draft.'); }
    finally { setBusy(false); }
  }

  return <>
    <button type="button" title="Create social draft" aria-label="Create social draft" onClick={() => { setNotice(''); setOpen(true); }}><Share2 size={16} /></button>
    {open && createPortal(
      <div className="cms-drawer-backdrop" onMouseDown={(event) => { if (event.target === event.currentTarget) setOpen(false); }}>
        <aside className="cms-drawer" role="dialog" aria-modal="true" aria-label="Create social draft">
          <header><div><span className="kicker">SOCIAL PUBLISHING</span><h2>Create social draft</h2></div><button type="button" aria-label="Close" onClick={() => setOpen(false)}><X /></button></header>
          <form className="cms-drawer-form" onSubmit={create}>
            <p>Select the Facebook and Instagram accounts for this post. Instagram requires an image attached to the marketing post.</p>
            {loading ? <p>Loading social accounts…</p> : accounts.map((account) => <label key={account.public_id} className="checkbox-row"><input type="checkbox" checked={selected.includes(account.public_id)} onChange={(event) => setSelected(event.target.checked ? [...selected, account.public_id] : selected.filter((id) => id !== account.public_id))} />{account.name} · {account.provider}</label>)}
            {!loading && !accounts.length && !notice && <p>No active Facebook or Instagram accounts found.</p>}
            <label>Website link (optional)<input type="url" value={link} onChange={(event) => setLink(event.target.value)} placeholder="https://logisti.omniservex.com/warehouses" /></label>
            <button type="submit" className="button primary" disabled={busy || loading || !selected.length}>{busy ? 'Creating…' : 'Create draft'}</button>
            {notice && <p role="status">{notice}</p>}
            {socialId && <Link className="button secondary" href={`/admin/social/posts/${socialId}`}>Review social draft</Link>}
          </form>
        </aside>
      </div>, document.body)}
  </>;
}
