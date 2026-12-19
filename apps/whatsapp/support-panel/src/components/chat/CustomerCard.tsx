import { tr } from '@/contexts/LanguageContext';
import React, { useEffect, useState } from "react";
import {
  X,
  User,
  CarFront,
  Phone,
  ShieldCheck,
  CalendarDays,
  ArrowUpRight,
  Send,
  RefreshCw,
} from "lucide-react";
import { useAppSelector } from "@/redux/hooks";
import { useChatRedux } from "@/hooks/useChatRedux";
import { http } from "@/services/http";
import { VehicleFinder } from "./VehicleFinder";
type Rental = {
  reference: string;
  vehicle: string;
  pickup_date: string;
  return_date: string;
  status: string;
  total_amount: string;
  payment_status: string;
};
type Profile = {
  name: string;
  type: string;
  verification_status: string;
  rentals: Rental[];
  documents: { public_id: string; name: string }[];
};
export const CustomerCard = () => {
  const { setShowCustomerCard } = useChatRedux();
  const { selectedConversationData: conversation, selectedConversation } =
    useAppSelector((s) => s.conversations);
  const [profile, setProfile] = useState<Profile | null>(null),
    [loading, setLoading] = useState(false),
    [error, setError] = useState(""),
    [tab, setTab] = useState<"overview" | "documents" | "rentals">("overview"),
    [documentTypes, setDocumentTypes] = useState(["driving_licence", "id_or_passport", "visa_if_applicable"]),
    [requesting, setRequesting] = useState(false),
    [requestStatus, setRequestStatus] = useState(""),
    [requestActive, setRequestActive] = useState(false);
  useEffect(() => {
    let active = true;
    setProfile(null);
    setError("");
    setRequestStatus("");
    if (!conversation?.phone) return;
    setLoading(true);
    http
      .get("/api/rental/customer", { params: { phone: conversation.phone } })
      .then((r) => {
        if (active) setProfile(r.data.data);
      })
      .catch(() => {
        if (active) setError("Rental customer details could not be loaded.");
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, [conversation?.phone]);
  useEffect(() => {
    let active=true; setRequestActive(false);
    if(selectedConversation) http.get(`/api/rental/conversations/${selectedConversation}/document-request`).then(r=>{if(active)setRequestActive(Boolean(r.data.data?.active));}).catch(()=>{});
    return ()=>{active=false;};
  },[selectedConversation]);
  async function stopRequest() {
    if(!selectedConversation)return;
    try {await http.delete(`/api/rental/conversations/${selectedConversation}/document-request`);setRequestActive(false);setRequestStatus(tr("Document collection stopped."));}
    catch {setRequestStatus(tr("Could not stop document collection."));}
  }
  // Reload when the documents tab opens and keep it current while visible.
  useEffect(() => {
    if (tab !== "documents" || !conversation?.phone) return;
    let current = true;
    const update = async () => {
      try {
        const response = await http.get("/api/rental/customer", { params: { phone: conversation.phone } });
        if (current) { setProfile(response.data.data); setError(""); }
      } catch {
        if (current) setError(tr("Rental customer details could not be loaded."));
      }
    };
    void update();
    const timer = window.setInterval(update, 15000);
    return () => { current = false; window.clearInterval(timer); };
  }, [tab, conversation?.phone]);
  async function refreshProfile() {
    if (!conversation?.phone) return;
    setLoading(true); setError("");
    try { const response = await http.get("/api/rental/customer", {params:{phone:conversation.phone}}); setProfile(response.data.data); }
    catch { setError(tr("Rental customer details could not be loaded.")); }
    finally { setLoading(false); }
  }
  async function requestDocuments() {
    if (!selectedConversation || !documentTypes.length) return;
    setRequesting(true); setRequestStatus("");
    try {
      await http.post(`/api/rental/conversations/${selectedConversation}/document-request`, {documents:documentTypes});
      setRequestActive(true); setRequestStatus(tr("Document request sent. The next photos or PDF files will be saved to this customer profile for seven days."));
    } catch { setRequestStatus(tr("Could not send document request.")); }
    finally { setRequesting(false); }
  }
  async function downloadDocument(doc: {public_id:string; name:string}) {
    try {
      const response = await http.get(`/api/rental/documents/${doc.public_id}`, { responseType: "blob" });
      const url = URL.createObjectURL(response.data);
      const link = document.createElement("a"); link.href = url; link.download = doc.name; link.click();
      setTimeout(() => URL.revokeObjectURL(url), 1000);
    } catch { setError("Document could not be downloaded."); }
  }
  function draft(b: Rental) {
    if (!selectedConversation) return;
    const message = `Hello ${profile?.name.replace(" (Demo)", "") || ""}, here are the details of your Maestro rental ${b.reference}:\nVehicle: ${b.vehicle}\nPick-up: ${b.pickup_date}\nReturn: ${b.return_date}\nStatus: ${b.status}\n\nPlease let us know if you need help with your rental. (Demo)`;
    sessionStorage.setItem(
      `draft-${selectedConversation}`,
      JSON.stringify({ message }),
    );
    window.dispatchEvent(
      new CustomEvent("composer:set-message", {
        detail: {
          conversationId: selectedConversation,
          message,
          append: false,
        },
      }),
    );
  }
  return (
    <aside className="h-full w-full border-l border-slate-200 bg-white flex flex-col">
      <header className="flex items-center justify-between border-b border-slate-100 px-5 py-5">
        <div>
          <p className="text-[9px] tracking-widest text-amber-600">
            {tr("MAESTRO CUSTOMER CARE")}
          </p>
          <h2 className="mt-1 text-base font-semibold text-slate-800">
            {tr("Rental customer")}
          </h2>
        </div>
        <button
          onClick={() => setShowCustomerCard(false)}
          aria-label="Close customer details"
        >
          <X size={18} />
        </button>
      </header>
      <div className="flex border-b border-slate-200 px-3" role="tablist" aria-label="Customer profile sections">
        {([['overview','Overview'],['documents','Documents'],['rentals','Rentals']] as const).map(([id,label]) => <button key={id} role="tab" aria-selected={tab===id} onClick={()=>setTab(id)} className={`flex-1 border-b-2 py-3 text-xs font-semibold ${tab===id?'border-amber-600 text-amber-800':'border-transparent text-slate-500 hover:text-slate-800'}`}>{tr(label)}{id==='documents' && profile?.documents?.length ? ` (${profile.documents.length})` : ''}</button>)}
      </div>
      <div className="flex-1 overflow-y-auto p-5 space-y-5">
        <div className="rounded-xl border border-slate-200 p-4">
          <div className="flex items-start gap-3">
            <span className="grid h-10 w-10 place-items-center rounded-full bg-amber-50 text-amber-700">
              <User size={20} />
            </span>
            <div>
              <h3 className="text-sm font-semibold">
                {profile?.name || conversation?.customerName || "Customer"}
              </h3>
              <p className="mt-1 flex items-center gap-1 text-xs text-slate-500">
                <Phone size={11} />
                {conversation?.phone}
              </p>
            </div>
          </div>
          {loading && (
            <p className="mt-3 text-xs text-slate-500">
              {tr("Loading rental records…")}
            </p>
          )}
          {error && <p className="mt-3 text-xs text-red-600">{error}</p>}
          {profile && (
            <div className="mt-4 flex gap-2">
              <span className="rounded bg-slate-100 px-2 py-1 text-[10px] capitalize text-slate-600">
                {profile.type}
              </span>
              <span className="flex items-center gap-1 rounded bg-emerald-50 px-2 py-1 text-[10px] capitalize text-emerald-700">
                <ShieldCheck size={11} />
                {profile.verification_status}
              </span>
            </div>
          )}
          {!loading && !error && !profile && (
            <p className="mt-3 text-xs text-slate-500">
              No matching rental profile yet. Capture a rental request to create
              a customer record.
            </p>
          )}
        </div>
        {tab === 'overview' && <div className="rounded-xl border border-amber-100 bg-amber-50/50 p-4">
          <CarFront size={22} className="text-amber-700" />
          <h3 className="mt-2 text-sm font-semibold">{tr("Find their next drive.")}</h3>
          <p className="mb-4 mt-2 text-xs leading-relaxed text-slate-500">
            Search the rental fleet by dates, branch and budget. Prepare a
            shortlist directly in this conversation.
          </p>
          <VehicleFinder />
        </div>}
        {tab === 'documents' && <div className="rounded-xl border border-slate-200 p-4">
          <h3 className="text-sm font-semibold">{tr("Customer documents")}</h3>
          <p className="mt-1 text-xs text-slate-500">{tr("Choose the documents to request from this customer.")}</p>
          <div className="mt-3 space-y-2">{([['driving_licence','Driving licence'],['id_or_passport','Emirates ID or passport'],['visa_if_applicable','Visa where applicable']] as const).map(([id,label])=><label className="flex items-center gap-2 text-xs" key={id}><input type="checkbox" checked={documentTypes.includes(id)} onChange={e=>setDocumentTypes(e.target.checked?[...documentTypes,id]:documentTypes.filter(value=>value!==id))}/>{tr(label)}</label>)}</div>
          <button type="button" onClick={()=>void requestDocuments()} disabled={requesting||!documentTypes.length||!selectedConversation} className="mt-4 rounded-lg bg-amber-700 px-3 py-2 text-xs font-semibold text-white disabled:opacity-50">{tr(requesting?'Sending...':'Request documents')}</button>
          {requestActive && <p className="mt-2 text-xs text-slate-600">{tr("Document collection is active.")} <button type="button" className="text-amber-700 underline" onClick={()=>void stopRequest()}>{tr("Stop collection")}</button></p>}
          {requestStatus && <p role="status" className="mt-2 text-xs text-slate-600">{requestStatus}</p>}
          <div className="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs font-semibold"><span>{tr("Received documents")}</span><button type="button" onClick={()=>void refreshProfile()} disabled={loading} className="flex items-center gap-1 text-amber-700"><RefreshCw size={13}/>{tr("Refresh")}</button></div>
          {(profile?.documents || []).length === 0 && <p className="mt-2 text-xs text-slate-500">{tr("No documents uploaded.")}</p>}
          {(profile?.documents || []).map(doc => <button key={doc.public_id} onClick={() => void downloadDocument(doc)} className="mt-2 block text-left text-xs text-amber-700 underline">{doc.name} · Download</button>)}
        </div>}
        {tab === 'overview' && profile && <div className="rounded-xl border border-slate-200 p-4"><h3 className="text-sm font-semibold">{tr("Payment follow-up")}</h3><p className="mt-2 text-xs text-slate-500">{profile.rentals.filter(r => !['demo_paid','paid'].includes(r.payment_status) && r.status !== 'cancelled').length} rental(s) need payment review. Exact balance is unavailable until payments are recorded.</p></div>}
        {tab === 'rentals' && <div>
          <h3 className="mb-3 flex items-center gap-2 text-sm font-semibold">
            <CalendarDays size={16} />
            {tr("Rental history")}{" "}
            <span className="ml-auto text-xs text-slate-400">
              {profile?.rentals.length || 0}
            </span>
          </h3>
          <div className="space-y-3">
            {profile?.rentals.map((b) => (
              <article
                className="rounded-lg border border-slate-200 p-4"
                key={b.reference}
              >
                <div className="flex justify-between gap-2">
                  <b className="text-xs">{b.reference}</b>
                  <span className="rounded bg-slate-100 px-2 py-0.5 text-[10px] capitalize text-slate-600">
                    {b.status}
                  </span>
                </div>
                <h4 className="mt-3 text-sm font-medium">{b.vehicle}</h4>
                <p className="mt-2 text-[11px] text-slate-500">
                  {b.pickup_date} → {b.return_date}
                </p>
                <p className="mt-2 text-xs">
                  AED {Number(b.total_amount).toLocaleString()}{" "}
                  <span className="text-[10px] text-slate-400">
                    · {b.payment_status.replaceAll("_", " ")}
                  </span>
                </p>
                <button
                  className="mt-4 flex items-center gap-2 text-[11px] font-medium text-amber-700"
                  onClick={() => draft(b)}
                >
                  <Send size={12} />
                  {tr("Prepare rental details")}
                </button>
              </article>
            ))}
          </div>
        </div>}
        <a
          className="flex items-center justify-between rounded-lg bg-slate-900 p-4 text-xs text-white"
          href={`${window.location.origin}/operations`}
          target="_blank"
          rel="noreferrer"
        >
          {tr("Open rental management")}
          <ArrowUpRight size={15} />
        </a>
        <p className="text-[9px] leading-relaxed text-slate-400">
          Demo customer records. Messages sent in this isolated demo are
          recorded locally and are not delivered to WhatsApp.
        </p>
      </div>
    </aside>
  );
};
