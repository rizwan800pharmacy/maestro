import AvailabilityCalendar from './AvailabilityCalendar';
import { tr } from '@/contexts/LanguageContext';
import React, { useEffect, useRef, useState } from "react";
import {
  CarFront,
  Search,
  X,
  Check,
  Copy,
  Send,
  CalendarDays,
  MapPin,
  Users,
  ArrowUpRight,
} from "lucide-react";
import { http } from "@/services/http";
import { useAppSelector } from "@/redux/hooks";
import "./vehicle-finder.css";
type Vehicle = {
  id: string;
  name: string;
  category: string;
  branch: string;
  year: number;
  seats: number;
  daily_rate: string;
  weekly_rate: string;
  monthly_rate: string;
  transmission: string;
  deposit: string;
  image_url: string;
  quote?: { total_amount: number; days: number };
};
type Customer = {
  name: string;
  type: string;
  verification_status: string;
  rentals: {
    reference: string;
    vehicle: string;
    pickup_date: string;
    return_date: string;
    status: string;
    total_amount: string;
  }[];
};
export function VehicleFinder() {
  const [open, setOpen] = useState(false),
    [q, setQ] = useState(""),
    [branch, setBranch] = useState(""),
    [category, setCategory] = useState(""),
    [from, setFrom] = useState(""),
    [until, setUntil] = useState(""),
    [max, setMax] = useState(""),
    [vehicles, setVehicles] = useState<Vehicle[]>([]),
    [calendarVehicle, setCalendarVehicle] = useState<Vehicle | null>(null),
    [searched, setSearched] = useState(false),
    [bookingBusy, setBookingBusy] = useState(false),
    [sendingVehicles, setSendingVehicles] = useState(false),
    [bookingNotice, setBookingNotice] = useState(""),
    [selected, setSelected] = useState<Vehicle[]>([]),
    [busy, setBusy] = useState(false),
    [error, setError] = useState(""),
    [publicUrl, setPublicUrl] = useState(""),
    [copied, setCopied] = useState(false),
    [customer, setCustomer] = useState<Customer | null>(null);
  const { selectedConversation, selectedConversationData } = useAppSelector(
    (s) => s.conversations,
  );
  const dlg = useRef<HTMLDialogElement>(null),
    searchId = useRef(0);
  const selectedDates = useRef("");
  useEffect(() => {
    if (open) dlg.current?.showModal();
    else dlg.current?.close();
  }, [open]);
  useEffect(() => {
    searchId.current++;
    setBusy(false);
    setCopied(false);
    setSelected([]);
    setVehicles([]);
    setError("");
  }, [q, branch, category, from, until, max]);
  useEffect(() => {
    if (!open || Boolean(from) !== Boolean(until)) return;
    const timer=window.setTimeout(() => void search(), 250);
    return () => window.clearTimeout(timer);
  }, [open,q,branch,category,from,until,max]);
  useEffect(() => {
    setSelected([]);
    setCustomer(null);
  }, [selectedConversation]);
  useEffect(() => {
    if (!open || !selectedConversationData?.phone) return;
    let active = true;
    http
      .get("/api/rental/customer", {
        params: { phone: selectedConversationData.phone },
      })
      .then((r) => {
        if (active) setCustomer(r.data.data);
      })
      .catch(() => {
        if (active) setCustomer(null);
      });
    return () => {
      active = false;
    };
  }, [open, selectedConversationData?.phone]);
  async function search() {
    const id = ++searchId.current;
    setBusy(true);
    setError("");
    try {
      const r = await http.get("/api/rental/vehicles", {
        params: {
          q,
          branch,
          category,
          pickup_date: from || undefined,
          return_date: until || undefined,
          max_daily_rate: max || undefined,
        },
      });
      if (id !== searchId.current) return;
      setVehicles(r.data.data);
      setSearched(true);
      setPublicUrl(r.data.meta.public_url);
      selectedDates.current = `${from}|${until}`;
    } catch (e: any) {
      if (id === searchId.current)
        setError(
          Object.values(e.response?.data?.errors ?? {})
            .flat()
            .join(" ") ||
            e.response?.data?.message ||
            "Could not load rental inventory.",
        );
    } finally {
      if (id === searchId.current) setBusy(false);
    }
  }
  async function sendVehicleDetails() {
    if (!selectedConversation || !selected.length) return;
    setSendingVehicles(true);setError("");setBookingNotice("");
    try {
      const response=await http.post('/api/rental/vehicle-messages',{conversation_id:selectedConversation,vehicle_ids:selected.map(v=>v.id),...(from&&until?{pickup_date:from,return_date:until}:{})});
      const {sent=[],failed=[],demo}=response.data;
      if (failed.length) {
        const sentIds=new Set(sent.map((item:{vehicle_id:string})=>item.vehicle_id));
        setSelected(current=>current.filter(v=>!sentIds.has(v.id)));
        setError(`${sent.length} ${tr('sent')}. ${failed[0]?.reason||tr('Could not send vehicle details.')}`);
      } else {
        setSelected([]);
        setBookingNotice(demo ? tr('Vehicle messages recorded in the demo conversation; no WhatsApp message was delivered.') : tr('Vehicle images and details sent to the customer.'));
      }
    } catch (e:any) { setError(e.response?.data?.message || tr('Could not send vehicle details.')); }
    finally {setSendingVehicles(false);}
  }
  async function createRentalRequest() {
    if (!selectedConversation || selected.length !== 1 || !from || !until) return;
    const v=selected[0];
    if (!window.confirm(tr("Create a rental request for this customer and confirm they agreed to be contacted? No payment will be taken."))) return;
    setBookingBusy(true);setError("");setBookingNotice("");
    try {
      const response=await http.post('/api/rental/requests',{conversation_id:selectedConversation,vehicle_id:v.id,pickup_date:from,return_date:until,pickup_location:v.branch,confirmed:true});
      setBookingNotice(`${tr("Rental request created")}: ${response.data.data.reference} · ${tr("Awaiting team confirmation")}`);
      setSelected([]); await search();
    } catch (e:any) {setError(Object.values(e.response?.data?.errors??{}).flat().join(' ')||e.response?.data?.message||tr('Unable to create rental request.'));}
    finally {setBookingBusy(false);}
  }
  const share =
    selected.length && publicUrl
      ? `${publicUrl}/share/vehicles?${new URLSearchParams({ ids: selected.map((v) => v.id).join(","), ...(from ? { pickup_date: from, return_date: until } : {}) })}`
      : "";
  function draft() {
    if (!selectedConversation || !share) return;
    const message = `Hello! Here are your Maestro rental options${from ? ` for ${from} to ${until}` : ""}:\n\n${selected.map((v) => `• ${v.name} (${v.branch}) — AED ${Number(v.daily_rate).toLocaleString()}/day${v.quote ? `, estimated total AED ${v.quote.total_amount.toLocaleString()} incl. VAT` : ""}. Deposit AED ${Number(v.deposit).toLocaleString()} extra.`).join("\n")}\n\nView your shortlist: ${share}\n\nDemo rates. Availability and documents require team confirmation.`;
    const payload = {
      conversationId: selectedConversation,
      message,
      append: false,
    };
    sessionStorage.setItem(
      `draft-${selectedConversation}`,
      JSON.stringify({ message }),
    );
    window.dispatchEvent(
      new CustomEvent("composer:set-message", { detail: payload }),
    );
    setOpen(false);
  }
  return (
    <>
      <button
        className="vf-launch"
        onClick={() => {
          setOpen(true);
          setError("");
        }}
      >
        <CarFront size={15} />
        {tr("Search vehicles")}
      </button>
      <dialog
        className="vf-dialog"
        ref={dlg}
        onCancel={() => setOpen(false)}
        onClick={(e) => {
          if (e.target === e.currentTarget) setOpen(false);
        }}
      >
        <header>
          <div>
            <p>{tr("MAESTRO RENTAL DESK")}</p>
            <h2>{tr("Find the right drive.")}</h2>
            <span>
              {tr("Live inventory from your rental backend · Sample demo rates")}
            </span>
          </div>
          <button
            onClick={() => setOpen(false)}
            aria-label="Close vehicle finder"
          >
            <X size={20} />
          </button>
        </header>
        <div className="vf-body">
          {customer && (
            <section className="vf-customer">
              <Users size={20} />
              <div>
                <strong>{customer.name}</strong>
                <p>
                  {customer.type} · Documents {customer.verification_status}
                </p>
                {customer.rentals.slice(0, 2).map((b) => (
                  <small key={b.reference}>
                    {b.reference} · {b.vehicle} · {b.pickup_date} →{" "}
                    {b.return_date} · {b.status}
                  </small>
                ))}
              </div>
              <a
                href={`${publicUrl || window.location.origin}/operations`}
                target="_blank"
                rel="noreferrer"
              >
                {tr("Rental desk")} <ArrowUpRight size={14} />
              </a>
            </section>
          )}
          <form
            className="vf-filters"
            onSubmit={(e) => {
              e.preventDefault();
              void search();
            }}
          >
            <label className="vf-wide">
              {tr("Search vehicle")}
              <input
                value={q}
                onChange={(e) => setQ(e.target.value)}
                placeholder={tr("Model or brand, e.g. Nissan Patrol")}
              />
            </label>
            <label>
              {tr("Branch")}
              <select
                value={branch}
                onChange={(e) => setBranch(e.target.value)}
              >
                <option value="">{tr("All branches")}</option>
                <option>Dubai</option>
                <option>Abu Dhabi</option>
              </select>
            </label>
            <label>
              {tr("Category")}
              <select
                value={category}
                onChange={(e) => setCategory(e.target.value)}
              >
                <option value="">{tr("All categories")}</option>
                {["Economy", "Sedan", "SUV", "Luxury", "Sports"].map((s) => (
                  <option key={s}>{s}</option>
                ))}
              </select>
            </label>
            <label>
              {tr("Pick-up date")}
              <input
                type="date"
                value={from}
                onChange={(e) => setFrom(e.target.value)}
                required={!!until}
              />
            </label>
            <label>
              {tr("Return date")}
              <input
                type="date"
                value={until}
                min={from}
                onChange={(e) => setUntil(e.target.value)}
                required={!!from}
              />
            </label>
            <label>
              {tr("Max daily rate (AED)")}
              <input
                type="number"
                min="0"
                value={max}
                onChange={(e) => setMax(e.target.value)}
                placeholder={tr("Any budget")}
              />
            </label>
            <button className="vf-primary" disabled={busy}>
              <Search size={15} />
              {tr(busy ? "Searching…" : "Search vehicles")}
            </button>
          </form>
          {bookingNotice && <p className="vf-booking-notice" role="status">{bookingNotice}</p>}
          {error && (
            <p className="vf-error" role="alert">
              {error}
            </p>
          )}
          {calendarVehicle && <AvailabilityCalendar key={calendarVehicle.id} vehicle={calendarVehicle} pickup={from} dropoff={until} onChange={(start,end)=>{setFrom(start);setUntil(end)}} onClose={()=>setCalendarVehicle(null)} />}
          {busy && <p className="vf-loading" role="status">{tr("Loading vehicles…")}</p>}
          {!busy && searched && <p className="vf-count">{vehicles.length} {tr("vehicles found")}{from && until ? ` · ${from} → ${until}` : ` · ${tr("Select dates to check availability")}`}</p>}
          <div className="vf-results">
            {vehicles.map((v) => {
              const added = selected.some((s) => s.id === v.id);
              return (
                <article
                  className={`vf-car ${added ? "selected" : ""}`}
                  key={v.id}
                >
                  <img
                    src={
                      v.image_url.startsWith("/")
                        ? `${publicUrl}${v.image_url}`
                        : v.image_url
                    }
                    alt={v.name}
                  />
                  <div>
                    <p>
                      {v.category} · {v.branch}
                    </p>
                    <h3>{v.name}</h3>
                    <span>
                      {v.year} · {v.seats} {tr("seats")}
                    </span>
                    <strong>
                      AED {Number(v.daily_rate).toLocaleString()}
                      <small> {tr("/ day")}</small>
                    </strong>
                    {v.quote && (
                      <span className="vf-quote">
                        {v.quote.days} days · AED{" "}
                        {v.quote.total_amount.toLocaleString()} {tr("incl. VAT")}
                      </span>
                    )}
                    <small>{tr("Weekly")}: AED {Number(v.weekly_rate).toLocaleString()} · {tr("Monthly")}: AED {Number(v.monthly_rate).toLocaleString()}</small>
                    <small>{v.transmission} · {tr("Deposit AED")} {Number(v.deposit).toLocaleString()}</small>
                    <div className="vf-car-actions"><button type="button" onClick={()=>setCalendarVehicle(v)}>{tr("View calendar")}</button><button type="button" onClick={()=>setSelected(s=>added?s.filter(c=>c.id!==v.id):s.length<3?[...s,v]:s)}>{added ? tr("Remove") : tr("Add to shortlist")}</button></div>
                  </div>
                </article>
              );
            })}
          </div>
          {!vehicles.length && !busy && searched && (
            <div className="vf-empty">
              <CarFront size={30} />
              <p>{tr("No vehicles match these filters or dates.")}</p>
              <span>
                Requested, confirmed and active rentals are excluded for
                overlapping dates.
              </span>
            </div>
          )}
          {selected.length > 0 && (
            <section className="vf-shortlist">
              <div>
                <b>Your shortlist ({selected.length}/3)</b>
                <span>
                  Prepare a draft for the selected conversation, or copy the
                  comparison link.
                </span>
              </div>
              <div>
                <button
                  onClick={async () => {
                    try {
                      await navigator.clipboard.writeText(share);
                      setCopied(true);
                    } catch {
                      setError(
                        "Clipboard unavailable. Select and copy the link below.",
                      );
                    }
                  }}
                >
                  <Copy size={14} />
                  {copied ? "Copied" : "Copy link"}
                </button>
                <button type="button" className="vf-primary" onClick={()=>void sendVehicleDetails()} disabled={sendingVehicles || !selectedConversation || selectedDates.current !== `${from}|${until}`}><Send size={14}/>{tr(sendingVehicles?'Sending vehicles…':'Send images and details')}</button>
                <button type="button" onClick={()=>void createRentalRequest()} disabled={bookingBusy || !selectedConversation || selected.length!==1 || !from || !until || selectedDates.current !== `${from}|${until}`}>
                  <CalendarDays size={14}/>{tr(bookingBusy?'Creating…':'Create rental request')}
                </button>
                <button
                  className="vf-primary"
                  disabled={
                    !selectedConversation ||
                    selectedDates.current !== `${from}|${until}`
                  }
                  onClick={draft}
                >
                  <Send size={14} />
                  {tr("Prepare WhatsApp reply")}
                </button>
              </div>
              <a href={share} target="_blank" rel="noreferrer">
                {share}
              </a>
              {!selectedConversation && (
                <small>
                  {tr("Select a conversation in the inbox to prepare a reply.")}
                </small>
              )}
            </section>
          )}
        </div>
      </dialog>
    </>
  );
}
