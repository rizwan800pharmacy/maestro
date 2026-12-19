'use client';
import { ChangeEvent, useState } from 'react';

type Session = { token: string; organization: { id: string } };
export function MarketingImageUpload({session, onChange}: {session: Session; onChange: (id: string) => void}) {
  const [preview, setPreview] = useState('');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  async function upload(event: ChangeEvent<HTMLInputElement>) {
    const file = event.target.files?.[0];
    if (!file) return;
    setError(''); setBusy(true);
    try {
      const form = new FormData(); form.append('file', file); form.append('alt_text', file.name.replace(/\.[^.]+$/, '').slice(0, 300) || 'Marketing image');
      const response = await fetch('/backend/api/v1/admin/cms/media', {method: 'POST', headers: {Accept: 'application/json', Authorization: `Bearer ${session.token}`, 'X-Organization-ID': session.organization.id}, body: form});
      const data = await response.json();
      if (!response.ok) throw new Error(data.message || 'Image upload failed.');
      onChange(data.data.id); setPreview(data.data.source_url || data.data.url);
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Image upload failed.'); }
    finally { setBusy(false); }
  }
  return <div><label>Post image<input type="file" accept="image/jpeg,image/png,image/webp" onChange={upload} disabled={busy} /></label><p>{busy ? 'Uploading image…' : 'Upload a JPEG, PNG or WebP image for the post.'}</p>{error && <p role="alert">{error}</p>}{preview && <img src={preview} alt="Selected post image" style={{maxWidth: 260, maxHeight: 200, objectFit: 'contain'}} />}</div>;
}
