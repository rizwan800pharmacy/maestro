'use client';
import {useCallback,useEffect,useState} from 'react';
type Session={token:string;organization:{id:string}};
type Delivery={public_id:string;event:string;recipient:string;status:string;reference:string;created_at:string;sent_at:string|null};
export default function BookingEmailDeliveries({session}:{session:Session|null}){
 const [items,setItems]=useState<Delivery[]>([]);const [error,setError]=useState('');const [busy,setBusy]=useState(false);
 const load=useCallback(async()=>{if(!session)return;setBusy(true);setError('');try{const r=await fetch('/backend/api/v1/rental/admin/notifications/booking-deliveries',{headers:{Authorization:`Bearer ${session.token}`,'X-Organization-ID':session.organization.id,Accept:'application/json'},cache:'no-store'});if(!r.ok)throw Error();setItems((await r.json()).data||[])}catch{setError('Could not load booking email delivery history.')}finally{setBusy(false)}},[session]);
 useEffect(()=>{void load()},[load]);
 return <section className="cms-table-card booking-email-deliveries"><h2>Booking email delivery</h2><p>Shows up to 100 recent messages. “Sent” means accepted by the SMTP server; it does not confirm inbox delivery. Failed or interrupted messages need staff review.</p><button type="button" className="button secondary" onClick={()=>void load()} disabled={!session||busy}>Refresh</button>{error&&<p role="alert">{error}</p>}{!items.length&&!error&&<p>No booking emails queued yet.</p>}{items.length>0&&<div className="booking-email-table"><table><thead><tr><th>Booking</th><th>Message</th><th>Recipient</th><th>Status</th><th>Created</th></tr></thead><tbody>{items.map(item=><tr key={item.public_id}><td>{item.reference}</td><td>{item.event.replaceAll('_',' ')}</td><td>{item.recipient}</td><td>{item.status}</td><td>{new Date(item.created_at).toLocaleString('en-AE',{timeZone:'Asia/Dubai',dateStyle:'medium',timeStyle:'short'})}</td></tr>)}</tbody></table></div>}</section>
}
