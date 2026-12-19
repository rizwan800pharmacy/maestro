'use client';
import { readAttribution } from '../lib/attribution';

import { FormEvent, useState } from 'react';
import { Send } from 'lucide-react';
import { Notice, PhoneInput } from './FormControls';

export function ContactEnquiryForm({ warehouse }: { warehouse?: { id: string; name: string; reference: string } } = {}) {
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault(); setBusy(true); setError(''); setSuccess('');
    const form = event.currentTarget; const values = Object.fromEntries(new FormData(form)); const params = new URLSearchParams(location.search);
    const saved = readAttribution();
    const body = { warehouse_id: warehouse?.id || null, name: values.name, email: values.email, phone: values.phone, company: values.company, message: values.message, consent: values.consent === 'on', website: values.website, data: { enquiry_type: values.enquiry_type }, referrer: document.referrer || location.href, utm_source: params.get('utm_source') || saved.utm_source || null, utm_medium: params.get('utm_medium') || saved.utm_medium || null, utm_campaign: params.get('utm_campaign') || saved.utm_campaign || null, utm_content: params.get('utm_content') || saved.utm_content || null, utm_term: params.get('utm_term') || saved.utm_term || null, fbclid: params.get('fbclid') || saved.fbclid || null };
    try {
      const response = await fetch('/backend/api/v1/forms/contact-enquiry/submissions', { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
      const payload = await response.json().catch(() => ({}));
      if (!response.ok) throw new Error(Object.values(payload.errors ?? {}).flat().join(' ') || payload.message || 'Unable to send your enquiry.');
      setSuccess(`${payload.data.message} Reference: ${payload.data.reference}`); form.reset();
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Unable to send your enquiry. Please contact info@logisti.ae.'); }
    finally { setBusy(false); }
  }

  return <form className={`contact-form${warehouse ? " warehouse-interest-form" : ""}`} onSubmit={submit}>
    {warehouse && <div className="full"><span className="kicker">WAREHOUSE ENQUIRY</span><h3>Interested in {warehouse.name}?</h3><p>Reference: {warehouse.reference}. Tell us what you need and our team will contact you.</p></div>}
    {error && <div className="full"><Notice message={error} tone="error" onDismiss={() => setError('')} /></div>}{success && <div className="full"><Notice message={success} tone="success" /></div>}
    <label>Full name<input name="name" autoComplete="name" required maxLength={120} placeholder="Your name" /></label><label>Work email<input name="email" type="email" autoComplete="email" required maxLength={255} placeholder="name@company.com" /></label>
    <label>Phone number<PhoneInput name="phone" /></label><label>Company<input name="company" autoComplete="organization" maxLength={180} placeholder="Company name" /></label>
    {!warehouse && <label className="full">I am looking to<select name="enquiry_type" defaultValue="warehouse"><option value="warehouse">Find warehouse space</option><option value="partner">List warehouse space</option><option value="logistics">Discuss logistics services</option><option value="support">Get account support</option></select></label>}
    <label className="full">Requirement<textarea name="message" rows={5} required maxLength={5000} placeholder="Location, storage type, capacity, dates and services required" /></label>
    <label className="form-consent full"><input name="consent" type="checkbox" required /><span>I agree that LOGISTI may use these details to respond to my enquiry. See the <a href="/privacy">privacy policy</a>.</span></label>
    <label className="form-honeypot" aria-hidden="true">Website<input name="website" tabIndex={-1} autoComplete="off" /></label><button className="button primary" disabled={busy}><Send size={17} />{busy ? 'Sending…' : 'Send enquiry'}</button>
  </form>;
}
