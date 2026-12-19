'use client';
import { useEffect, useRef } from 'react';
import { captureAttribution, saveAttributedWhatsApp } from '../lib/attribution';

export function SocialAttribution() {
  const sent = useRef(false);
  useEffect(() => {
    if (sent.current) return;
    sent.current = true;
    const query = new URLSearchParams(window.location.search);
    const attribution = captureAttribution();
    const postId = query.get('utm_content') || '';
    if (!/^[0-9A-HJKMNP-TV-Z]{26}$/.test(postId)) return;
    const eventId = crypto.randomUUID();
    void fetch('/backend/api/v1/social-visits', {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({post_id:postId, event_id:eventId, source:attribution.utm_source || null}), keepalive:true}).then(response => response.ok ? response.json() : null).then(payload => { if (payload?.data?.whatsapp_url) { saveAttributedWhatsApp(postId, payload.data.whatsapp_url); window.dispatchEvent(new Event('logisti-attribution')); } }).catch(() => {});
  }, []);
  return null;
}
