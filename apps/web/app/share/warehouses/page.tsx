'use client';

import { useEffect, useMemo, useRef, useState } from 'react';

export default function SharedWarehouseComparison() {
  const [items, setItems] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const recorded = useRef(false);
  const token = useMemo(() => typeof window === 'undefined' ? '' : new URLSearchParams(window.location.search).get('token') || '', []);
  const ids = useMemo(() => typeof window === 'undefined' ? [] : (new URLSearchParams(window.location.search).get('ids') || '').split(',').filter(Boolean).slice(0, 3), []);
  useEffect(() => {
    if (token) {
      fetch(`/backend/api/v1/warehouse-shares/${encodeURIComponent(token)}`).then(async (response) => response.ok ? (await response.json()).data : []).then((rows) => setItems(Array.isArray(rows) ? rows : [])).catch(() => setItems([])).finally(() => setLoading(false));
      if (!recorded.current) {
        recorded.current = true;
        void fetch(`/backend/api/v1/warehouse-shares/${encodeURIComponent(token)}/visits`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: '{}', keepalive: true });
      }
    } else {
      Promise.all(ids.map((id) => fetch(`/backend/api/v1/warehouses/${encodeURIComponent(id)}`).then((response) => response.json()).then((payload) => payload?.data).catch(() => null))).then((rows) => setItems(rows.filter(Boolean))).finally(() => setLoading(false));
    }
  }, [token, ids]);
  function recordWarehouseClick(id: string) {
    if (token) void fetch(`/backend/api/v1/warehouse-shares/${encodeURIComponent(token)}/visits`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ warehouse_id: id }), keepalive: true });
  }
  return <main style={{ minHeight: '100vh', background: '#f4f7fb', padding: '48px 6vw', color: '#172235' }}><div style={{ maxWidth: 1100, margin: '0 auto' }}><p style={{ letterSpacing: 2, color: '#32689d', fontSize: 11, fontWeight: 700 }}>SHARED BY LOGISTI</p><h1 style={{ fontSize: 42, margin: '8px 0' }}>Warehouse options for your operation</h1><p style={{ color: '#586b84' }}>Compare the spaces selected by your LOGISTI advisor. No account is required.</p>{loading ? <p>Loading spaces…</p> : <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit,minmax(280px,1fr))', gap: 18, marginTop: 30 }}>{items.map((item) => <article key={item.id} style={{ background: '#fff', border: '1px solid #d8e2ee', borderRadius: 16, overflow: 'hidden' }}><img src={item.image_urls?.[0] || '/assets/ambient.jpg'} alt="" style={{ width: '100%', height: 170, objectFit: 'cover' }} /><div style={{ padding: 18 }}><h2 style={{ fontSize: 20, margin: 0 }}>{item.name}</h2><p style={{ color: '#65758a' }}>{item.city} · {item.storage_type}</p><div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 12, marginTop: 18 }}><span><small>Available</small><strong style={{ display: 'block' }}>{Number(item.available_capacity_sqm || 0).toLocaleString()} sqm</strong></span><span><small>Rate</small><strong style={{ display: 'block' }}>{item.indicative_rate ? `AED ${item.indicative_rate} / ${item.rate_period || 'month'}` : 'On request'}</strong></span></div><a onClick={() => recordWarehouseClick(item.id)} href={`/warehouses/${item.id}`} style={{ display: 'inline-block', marginTop: 20, color: '#32689d', fontWeight: 700 }}>View full warehouse details →</a></div></article>)}</div>}{!loading && !items.length && <p>No shared warehouse options are available.</p>}<p style={{ marginTop: 42, fontSize: 12, color: '#8493a6' }}>LOGISTI · Warehouse and logistics coordination</p></div></main>;
}
