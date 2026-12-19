const key = 'logisti-campaign-attribution';
const fields = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'fbclid'] as const;
type Attribution = Partial<Record<(typeof fields)[number], string>> & { captured_at?: number };

export function captureAttribution(): Attribution {
  const query = new URLSearchParams(window.location.search);
  const incoming: Attribution = {};
  for (const field of fields) { const value = query.get(field); if (value) incoming[field] = value.slice(0, field === 'fbclid' ? 255 : field === 'utm_source' || field === 'utm_medium' ? 120 : 180); }
  if (!Object.keys(incoming).length) return readAttribution();
  incoming.captured_at = Date.now();
  try { sessionStorage.setItem(key, JSON.stringify(incoming)); } catch { /* Continue without browser storage. */ }
  return incoming;
}

export function readAttribution(): Attribution {
  try {
    const stored = JSON.parse(sessionStorage.getItem(key) || '{}') as Attribution;
    if (!stored.captured_at || Date.now() - stored.captured_at > 24 * 60 * 60 * 1000) { sessionStorage.removeItem(key); return {}; }
    return stored;
  } catch { return {}; }
}

export function saveAttributedWhatsApp(postId: string, url: string): void {
  if (!/^https:\/\/wa\.me\/[0-9]+\?/.test(url)) return;
  try { sessionStorage.setItem('logisti-attributed-whatsapp', JSON.stringify({postId, url})); } catch { /* Continue without browser storage. */ }
}

export function readAttributedWhatsApp(): string | null {
  try {
    const saved = JSON.parse(sessionStorage.getItem('logisti-attributed-whatsapp') || '{}') as {postId?:string;url?:string};
    const attribution = readAttribution();
    return saved.postId === attribution.utm_content && typeof saved.url === 'string' && /^https:\/\/wa\.me\/[0-9]+\?/.test(saved.url) ? saved.url : null;
  } catch { return null; }
}
