"use client";
import { useEffect, useState } from "react";
type Doc = { public_id: string; name: string; size: number };
type Props = { customerId: string; token: string; organizationId: string };
export default function CustomerDocuments({customerId,token,organizationId}: Props) {
 const [docs,setDocs]=useState<Doc[]>([]),[file,setFile]=useState<File|null>(null),[name,setName]=useState(''),[message,setMessage]=useState(''),[busy,setBusy]=useState(false);
 const root=`/backend/api/v1/rental/admin/customers/${customerId}/documents`;
 const headers={Authorization:`Bearer ${token}`,'X-Organization-ID':organizationId,Accept:'application/json'};
 async function load(){const response=await fetch(root,{headers});if(!response.ok)throw Error('Unable to load documents.');const body=await response.json();setDocs(body.data);}
 useEffect(()=>{void load().catch(()=>setMessage('Unable to load documents.'));},[customerId,token,organizationId]);
 async function upload(){if(!file)return;setBusy(true);setMessage('');try{const data=new FormData();data.append('document',file);data.append('name',name.trim()||file.name);const response=await fetch(root,{method:'POST',headers,body:data});if(!response.ok){const body=await response.json().catch(()=>({}));throw Error(body.message||'Upload failed.');}setName('');setFile(null);await load();setMessage('Document uploaded.');}catch(e){setMessage(e instanceof Error?e.message:'Upload failed.');}finally{setBusy(false);}}
 async function download(doc:Doc){try{const r=await fetch(`${root}/${doc.public_id}`,{headers});if(!r.ok)throw Error('Download failed.');const url=URL.createObjectURL(await r.blob());const a=document.createElement('a');a.href=url;a.download=doc.name;a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);}catch{setMessage('Download failed.');}}
 return <div className="wide" style={{borderTop:'1px solid #e0e8d6',paddingTop:16}}><strong>Customer documents</strong><p>Upload PDF, JPG or PNG files up to 10 MB. Documents are private to authorized staff.</p>{docs.map(d=><div key={d.public_id}><button type="button" className="mo-inline-link" onClick={()=>void download(d)}>{d.name} · Download</button></div>)}{!docs.length&&<p>No documents uploaded yet.</p>}<label>Document name<input value={name} onChange={e=>setName(e.target.value)} placeholder="e.g. Driving licence"/></label><label>File<input type="file" accept="application/pdf,image/jpeg,image/png" onChange={e=>setFile(e.target.files?.[0]||null)}/></label><button type="button" className="mo-inline-link" disabled={!file||busy} onClick={()=>void upload()}>{busy?'Uploading…':'Upload document'}</button><p role="status">{message}</p></div>;
}
