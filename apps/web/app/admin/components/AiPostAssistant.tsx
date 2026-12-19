'use client';

import { useState } from 'react';
import { Bot } from 'lucide-react';

type Session = { token: string; organization: { id: string } };

export function AiPostAssistant({ session, channel, social = false, onApply, context = '' }: { session: Session; channel: string; social?: boolean; onApply: (body: string) => void; context?: string }) {
  const [brief, setBrief] = useState('');
  const [instruction, setInstruction] = useState('');
  const [draft, setDraft] = useState('');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  async function generate() {
    if (!brief.trim()) { setError('Describe what the post should communicate.'); return; }
    setBusy(true); setError(''); setDraft('');
    try {
      const path = social ? '/admin/social/posts/generate-draft' : '/admin/marketing/posts/generate-draft';
      const response = await fetch(`/backend/api/v1${path}`, {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${session.token}`, 'X-Organization-ID': session.organization.id },
        body: JSON.stringify({ channel, brief: brief.trim(), instruction: [context, instruction.trim()].filter(Boolean).join(' ').slice(0, 1000) || null, persist: false }),
      });
      const payload = await response.json();
      if (!response.ok) throw new Error(payload.message || 'Unable to generate a draft.');
      setDraft(payload.data.body);
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Unable to generate a draft.'); }
    finally { setBusy(false); }
  }

  return <section className="account-panel"><h2><Bot size={19} /> Generate with AI</h2><p>Describe the post and review the generated text before adding it to your draft.</p><div className="campaign-form-grid"><label className="campaign-form-wide">Brief<textarea value={brief} onChange={event => setBrief(event.target.value)} maxLength={1000} rows={3} placeholder="Describe the vehicle or rental campaign and who it is for" /></label><label className="campaign-form-wide">Additional instructions (optional)<input value={instruction} onChange={event => setInstruction(event.target.value)} maxLength={1000} placeholder="For example: write in Arabic, with a friendly tone" /></label></div><button type="button" className="button secondary" disabled={busy} onClick={generate}>{busy ? 'Generating…' : 'Generate text'}</button>{error && <p role="alert">{error}</p>}{draft && <div><label>Generated text<textarea rows={7} value={draft} onChange={event => setDraft(event.target.value)} /></label><button type="button" className="button secondary" onClick={() => onApply(draft)}>Use in post</button></div>}</section>;
}
