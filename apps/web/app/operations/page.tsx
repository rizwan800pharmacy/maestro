"use client";
import BackofficeNav from "../components/BackofficeNav";
import { useRentalLocations } from "../components/useRentalLocations";
import CustomerDocuments from "./CustomerDocuments";
import CustomerAccounts from "./CustomerAccounts";
import AccountDocumentReview from "./AccountDocumentReview";
import RentalPayments from "./RentalPayments";
import PaymentMethodSettings from "./PaymentMethodSettings";
import {PhoneInput} from "../components/FormControls";
import VehicleMediaEditor from "./VehicleMediaEditor";
import VehicleMaintenance from "./VehicleMaintenance";
import VehicleSeasonRates from "./VehicleSeasonRates";
import VehicleDurationDiscounts from "./VehicleDurationDiscounts";
import ReturnPhotos from "./ReturnPhotos";
import { useCallback, useEffect, useState } from "react";
import Link from "next/link";
import {
  CarFront,
  LayoutDashboard,
  Users,
  CalendarDays,
  MessageCircle,
  ArrowUpRight,
  Plus,
  LogOut,
  Search,
  X,
  RefreshCw,
  Check,
  Download,
  Wrench,
} from "lucide-react";
import "../maestro.css";
import "./operations.css";
type Session = { token: string; organization: { id: string; name: string } };
type Vehicle = {
  id: number;
  public_id: string;
  reference: string;
  name: string;
  brand: string;
  year: number;
  category: string;
  branch: string;
  plate: string;
  color: string;
  seats: number;
  minimum_rental_days?: number;
  automatic_alternative_requests?: boolean | null;
  daily_rate: string;
  weekly_rate: string;
  monthly_rate: string;
  deposit: string;
  status: string;
  image_url: string;
  listing_image_url?: string | null;
  image_gallery?: string[] | null;
  video_url?: string | null;
  odometer: number;
  daily_km: number;
  body_style?: string | null; doors?: number | null; engine?: string | null; interior_color?: string | null; transmission?: string; fuel?: string; description?: string | null; description_ar?: string | null; features?: string[] | null; features_ar?: string[] | null;
};
type Customer = {
  id: number;
  public_id: string;
  name: string;
  phone: string;
  email: string;
  type: string;
  nationality: string;
  verification_status: string;
  testing?: boolean;
  license_number: string;
  license_expires_at: string;
};
type Rental = {
  public_id: string;
  reference: string;
  vehicle: Vehicle;
  customer: Customer;
  pickup_date: string;
  return_date: string;
  pickup_location: string;
  return_location: string;
  actual_return_branch?: {name:string} | null;
  return_odometer?: number | null;
  returned_at?: string | null;
  location_review_required?: boolean;
  return_inspection?: {fuel_percent:number;damage_reported:boolean;damage_details:string|null;safe_to_rent:boolean} | null;
  source: string;
  sales_channel?: string | null;
  app_platform?: string | null;
  status: string;
  hold_expires_at?: string | null;
  total_amount: string;
  price_snapshot?: {extras?: {id:string;name:string;billing:string;quantity:number;total:number}[];vat_enabled?:boolean;tax_amount?:number}|null;
  deposit: string;
  payment_status: string;
  website_account_id?: string | null;
  account_document_status?: {driving_licence:string;identity:string;visa:string} | null;
};
type Data = {
  vehicles: Vehicle[];
  customers: Customer[];
  rentals: Rental[];
  counts: Record<string, number>;
};
const cash = (n: number | string) =>
  Number(n).toLocaleString("en-AE", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const initial: Data = { vehicles: [], customers: [], rentals: [], counts: {} };
export default function Operations() {
  const [session, setSession] = useState<Session | null>(null),
    [ready, setReady] = useState(false),
    [data, setData] = useState<Data>(initial),
    [tab, setTab] = useState("Overview"),
    [query, setQuery] = useState(""),
    [error, setError] = useState(""),
    [notice, setNotice] = useState(""),
    [loading, setLoading] = useState(false),
    [modal, setModal] = useState<"vehicle" | "customer" | "rental" | null>(
      null,
    ),
    [edit, setEdit] = useState<Vehicle | null>(null),
    [editCustomer, setEditCustomer] = useState<Customer | null>(null),
    [statusFilter, setStatusFilter] = useState(""),
    [busy, setBusy] = useState(false);
  const rentalLocations = useRentalLocations();
  const [returning,setReturning] = useState<Rental|null>(null);
  const [reviewing,setReviewing] = useState<Rental|null>(null);
  const [returnDamage,setReturnDamage] = useState(false);
  const [photoRental,setPhotoRental] = useState<Rental|null>(null);
  const [documentRental,setDocumentRental] = useState<Rental|null>(null);
  const [paymentRental,setPaymentRental] = useState<Rental|null>(null);
  const [paymentSettings,setPaymentSettings] = useState(false);
  const [mediaBusy, setMediaBusy] = useState(false);
  const [holdMinutes, setHoldMinutes] = useState(60);
  useEffect(() => {
    try {
      const s = sessionStorage.getItem("maestro-session");
      if (s) { setSession(JSON.parse(s)); sessionStorage.setItem("logisti-cms-session", s); }
      const requested = new URLSearchParams(location.search).get("tab");
      if (requested && ["Overview", "Fleet", "Rentals", "Customers"].includes(requested)) setTab(requested);
    } catch {}
    setReady(true);
  }, []);
  useEffect(() => {
    const select = (event: Event) => { const tab = (event as CustomEvent<string>).detail; if (["Overview", "Fleet", "Rentals", "Customers"].includes(tab)) { setTab(tab); setQuery(""); setStatusFilter(""); } };
    window.addEventListener('maestro:tab', select);
    return () => window.removeEventListener('maestro:tab', select);
  }, []);
  const api = useCallback(
    async (path: string, method = "GET", body?: unknown) => {
      const r = await fetch(`/backend/api/v1/${path}`, {
        method,
        headers: {
          Accept: "application/json",
          "Content-Type": "application/json",
          ...(session
            ? {
                Authorization: `Bearer ${session.token}`,
                "X-Organization-ID": session.organization.id,
              }
            : {}),
        },
        body: body ? JSON.stringify(body) : undefined,
      });
      const p = await r.json();
      if (!r.ok)
        throw Error(
          Object.values(p.errors ?? {})
            .flat()
            .join(" ") ||
            p.message ||
            "Request failed",
        );
      return p;
    },
    [session],
  );
  const refresh = useCallback(async () => {
    setLoading(true);
    try {
      const p = await api("rental/admin/dashboard");
      setData(p.data);
      const settings = await api("rental/admin/hold-settings");
      setHoldMinutes(settings.data.minutes);
      setError("");
    } catch (e) {
      setError(e instanceof Error ? e.message : "Could not load dashboard");
    } finally {
      setLoading(false);
    }
  }, [api]);
  useEffect(() => {
    if (session) void refresh();
  }, [session, refresh]);
  async function login(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setBusy(true);
    setError("");
    const f = new FormData(e.currentTarget);
    try {
      const p = await api("auth/login", "POST", {
        email: f.get("email"),
        password: f.get("password"),
        device_name: "maestro-operations",
      });
      if (!p.data.organization) throw Error("No organisation assigned.");
      const s = {
        token: p.data.access_token,
        organization: p.data.organization,
      };
      sessionStorage.setItem("maestro-session", JSON.stringify(s));
      sessionStorage.setItem("logisti-cms-session", JSON.stringify(s));
      setSession(s);
    } catch (e) {
      setError(e instanceof Error ? e.message : "Could not sign in");
    } finally {
      setBusy(false);
    }
  }
  async function save(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setBusy(true);
    setError("");
    const f = Object.fromEntries(new FormData(e.currentTarget));
    try {
      if (modal === "vehicle") {
        await api(
          `rental/admin/vehicles${edit ? "/" + edit.public_id : ""}`,
          edit ? "PUT" : "POST",
          { ...f, automatic_alternative_requests: f.automatic_alternative_requests === 'default' ? null : f.automatic_alternative_requests === 'enabled', image_gallery: String(f.image_gallery || '').split('\n').map(x => x.trim()).filter(Boolean), video_url: f.video_url || null, listing_image_url: f.listing_image_url || null, description_ar: f.description_ar || null, features: String(f.features || '').split('\n').map(x=>x.trim()).filter(Boolean), features_ar: String(f.features_ar || '').split('\n').map(x=>x.trim()).filter(Boolean) },
        );
      } else if (modal === "customer") {
        await api(
          `rental/admin/customers${editCustomer ? "/" + editCustomer.public_id : ""}`,
          editCustomer ? "PUT" : "POST",
          f,
        );
      } else if (modal === "rental") {
        const c = data.customers.find((c) => c.public_id === f.customer_id);
        if (!c) throw Error("Choose a customer.");
        await api("rental/admin/requests", "POST", {
          ...f,
          name: c.name,
          phone: c.phone,
          email: c.email,
          customer_type: c.type,
          consent: true,
        });
      }
      setModal(null);
      setEdit(null);
      setEditCustomer(null);
      setNotice("Saved successfully.");
      await refresh();
    } catch (e) {
      setError(e instanceof Error ? e.message : "Could not save");
    } finally {
      setBusy(false);
    }
  }
  async function status(b: Rental, s: string) {
    setBusy(true);
    try {
      await api(`rental/admin/rentals/${b.public_id}`, "PATCH", { status: s });
      setNotice(`${b.reference} is now ${s}.`);
      await refresh();
    } catch (e) {
      setError(e instanceof Error ? e.message : "Could not update");
    } finally {
      setBusy(false);
    }
  }
  async function sendConfirmation(b: Rental) {
    setBusy(true);setError("");setNotice("");
    try { await api(`rental/admin/rentals/${b.public_id}/confirmation-email`, "POST", {});setNotice(`Confirmation email for ${b.reference} is queued. Check delivery history for its status.`); }
    catch (e) { setError(e instanceof Error ? e.message : "Could not queue confirmation email."); }
    finally { setBusy(false); }
  }
  async function saveHoldSettings() {
    setBusy(true);
    try {
      await api("rental/admin/hold-settings", "PUT", { minutes: holdMinutes });
      setNotice("Hold duration saved for new requests. Existing deadlines are unchanged.");
    } catch (e) {
      setError(e instanceof Error ? e.message : "Could not save hold duration");
    } finally { setBusy(false); }
  }
  async function recordReturn(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!returning) return;
    const form = new FormData(event.currentTarget);
    setBusy(true);setError("");
    try {
      const response = await api(`rental/admin/rentals/${returning.public_id}/return`, "POST", {actual_return_branch_id:form.get("actual_return_branch_id"), odometer:Number(form.get("odometer")), fuel_percent:Number(form.get("fuel_percent")), damage_reported:returnDamage, damage_details:form.get("damage_details") || null, safe_to_rent:form.get("safe_to_rent")==="yes", notes:form.get("notes") || null});
      const count = response.meta.upcoming_rentals_to_review;
      const affected = response.meta.unavailable_vehicle_bookings;
      setNotice(`${returning.reference} returned. ${count ? `${count} booking(s) need a location review. ` : ""}${form.get("safe_to_rent")==="no" ? `Vehicle marked for maintenance; review ${affected} affected booking(s).` : "Vehicle location updated."}`);
      setReturning(null);await refresh();
    } catch(e) {setError(e instanceof Error ? e.message : "Could not record return");} finally {setBusy(false);}
  }
  async function resolveReview(event: React.FormEvent<HTMLFormElement>) {
    event.preventDefault();if(!reviewing)return;
    const form=new FormData(event.currentTarget);setBusy(true);setError("");
    try {await api(`rental/admin/rentals/${reviewing.public_id}/location-review`,"POST",{notes:form.get("notes")});setNotice(`Location review recorded for ${reviewing.reference}.`);setReviewing(null);await refresh();}
    catch(e){setError(e instanceof Error?e.message:"Could not save location review");}finally{setBusy(false);}
  }
  async function logout() {
    try {
      await api("auth/logout", "POST");
    } catch {}
    sessionStorage.removeItem("maestro-session");
    sessionStorage.removeItem("logisti-cms-session");
    setSession(null);
    setData(initial);
  }
  const matches = (...v: unknown[]) =>
    v.join(" ").toLowerCase().includes(query.toLowerCase());
  const rentals = data.rentals.filter(
    (b) =>
      matches(b.reference, b.vehicle.name, b.customer.name, b.customer.phone) &&
      (!statusFilter || b.status === statusFilter),
  );
  function exportRentals() {
    const rows = [
      [
        "Reference",
        "Customer",
        "Vehicle",
        "Pickup",
        "Return",
        "Status",
        "Total AED",
        "Source",
      ],
      ...rentals.map((b) => [
        b.reference,
        b.customer.name,
        b.vehicle.name,
        b.pickup_date.slice(0, 10),
        b.return_date.slice(0, 10),
        b.status,
        b.total_amount,
        b.source,
      ]),
    ];
    const csv = rows
      .map((r) =>
        r.map((x) => `"${String(x).replaceAll('"', '""')}"`).join(","),
      )
      .join("\n");
    const u = URL.createObjectURL(new Blob([csv], { type: "text/csv" }));
    const a = document.createElement("a");
    a.href = u;
    a.download = "maestro-rentals.csv";
    a.click();
    URL.revokeObjectURL(u);
  }
  if (!ready)
    return <div className="maestro-site mo-login">Loading workspace…</div>;
  if (!session)
    return (
      <div className="maestro-site mo-login">
        <div className="mo-login-visual">
          <img src="/assets/maestro/logo.png" alt="Maestro" />
          <div>
            <p className="m-eyebrow">THE BUSINESS BEHIND THE JOURNEY</p>
            <h1>
              Your fleet.
              <br />
              Your customers.
              <br />
              <em>One workspace.</em>
            </h1>
            <p>Rental operations, connected to your customer conversations.</p>
          </div>
          <Link href="/">← Back to the website</Link>
        </div>
        <form onSubmit={login}>
          <span className="m-demo-label">ISOLATED CLIENT DEMO</span>
          <h2>Welcome back.</h2>
          <p>Sign in to your rental management workspace.</p>
          <label>
            Email
            <input
              type="email"
              name="email"
              defaultValue="demo@maestro.local"
              autoComplete="username"
              required
            />
          </label>
          <label>
            Password
            <input
              type="password"
              name="password"
              autoComplete="current-password"
              required
            />
          </label>
          {error && (
            <p className="m-error" role="alert">
              {error}
            </p>
          )}
          <button className="m-btn" disabled={busy}>
            {busy ? "Signing in…" : "Open workspace"}
            <ArrowUpRight size={18} />
          </button>
          <small>
            Use the demo credentials supplied with this installation.
          </small>
        </form>
      </div>
    );
  const nav = [
    { label: "Overview", icon: LayoutDashboard },
    { label: "Fleet", icon: CarFront },
    { label: "Rentals", icon: CalendarDays },
    { label: "Customers", icon: Users },
  ];
  return (
    <div className="maestro-site mo-app">
      <BackofficeNav />
      <section className="mo-main">
        <header>
          <span>
            Maestro <span>/</span> Back office <span>/</span> <b>{tab}</b>
          </span>
          <div>
            <span className="mo-live-dot" />
            Demo workspace <span className="mo-avatar">MM</span>
          </div>
        </header>
        <div className="mo-body">
          <div className="mo-heading">
            <div>
              <p className="m-eyebrow">DUBAI & ABU DHABI</p>
              <h1>
                {tab === "Overview"
                  ? "A clear view of your business."
                  : tab === "Fleet"
                    ? "Every car. Every detail."
                    : tab === "Rentals"
                      ? "Every journey, organised."
                      : "Your customers, connected."}
              </h1>
              <p>
                {tab === "Overview"
                  ? "Your fleet, upcoming rentals and customer activity at a glance."
                  : tab === "Fleet"
                    ? "Manage inventory, sample rates and maintenance availability."
                    : tab === "Rentals"
                      ? "Review requests and move rentals from confirmation to return."
                      : "Customer profiles, verification status and rental history."}
              </p>
            </div>
            <div>
              <button
                className="mo-refresh"
                title="Refresh data"
                onClick={() => void refresh()}
                disabled={loading}
              >
                <RefreshCw size={16} />
              </button>
              <button
                className="m-btn small"
                onClick={() => {
                  setEdit(null);
                  setEditCustomer(null);
                  setModal(
                    tab === "Fleet"
                      ? "vehicle"
                      : tab === "Customers"
                        ? "customer"
                        : "rental",
                  );
                  setError("");
                }}
              >
                <Plus size={16} />
                {tab === "Fleet"
                  ? "Add vehicle"
                  : tab === "Customers"
                    ? "Add customer"
                    : "New rental"}
              </button>
            </div>
          </div>
          {error && !modal && (
            <p className="m-error" role="alert">
              {error}
            </p>
          )}
          {notice && (
            <div className="m-success" role="status">
              <Check size={16} />
              <p>{notice}</p>
              <button
                onClick={() => setNotice("")}
                aria-label="Dismiss notification"
              >
                <X size={16} />
              </button>
            </div>
          )}
          {tab === "Overview" && (
            <>
              <div className="mo-stats">
                {[
                  {
                    label: "Total vehicles",
                    value: data.counts.fleet,
                    icon: CarFront,
                    desc: "Across two UAE branches",
                  },
                  {
                    label: "Active rentals",
                    value: data.counts.active,
                    icon: CalendarDays,
                    desc: "Currently out on the road",
                  },
                  {
                    label: "Pending requests",
                    value: data.counts.requests,
                    icon: MessageCircle,
                    desc: "Awaiting team confirmation",
                  },
                  {
                    label: "Recorded rental value",
                    value: `AED ${cash(data.counts.rental_value ?? 0)}`,
                    icon: LayoutDashboard,
                    desc: "Confirmed, active & completed · demo",
                  },
                ].map(({ label, value, icon: Icon, desc }) => (
                  <article key={label}>
                    <div>
                      <span>{label}</span>
                      <Icon size={18} />
                    </div>
                    <strong>{value ?? "—"}</strong>
                    <p>{desc}</p>
                  </article>
                ))}
              </div>
              <div className="mo-overview-grid">
                <section className="mo-panel">
                  <div className="mo-panel-head">
                    <h2>Rental activity</h2>
                    <button onClick={() => setTab("Rentals")}>
                      View all <ArrowUpRight size={14} />
                    </button>
                  </div>
                  {data.rentals.slice(0, 5).map((b) => (
                    <article className="mo-activity" key={b.public_id}>
                      <img src={b.vehicle.image_url} alt={b.vehicle.name} />
                      <div>
                        <b>{b.vehicle.name}</b>
                        <p>
                          {b.customer.name} · {b.reference}
                        </p>
                      </div>
                      <div>
                        <span className={`mo-status ${b.status}`}>
                          {b.status}
                        </span>
                        {b.location_review_required && <><small style={{color:'#a7351b'}}>Location review required</small><button className="mo-refresh" onClick={()=>{setError("");setReviewing(b);}}>Review location</button></>}
                        <p>
                          {b.pickup_date.slice(0, 10)} →{" "}
                          {b.return_date.slice(0, 10)}
                        </p>
                      </div>
                    </article>
                  ))}
                </section>
                <section className="mo-panel mo-branches">
                  <div className="mo-panel-head">
                    <h2>Branch overview</h2>
                  </div>
                  {["Dubai", "Abu Dhabi"].map((branch) => (
                    <article key={branch}>
                      <p>
                        {branch}
                        <b>
                          {
                            data.vehicles.filter((v) => v.branch === branch)
                              .length
                          }{" "}
                          cars
                        </b>
                      </p>
                      <div className="mo-bar">
                        <span
                          style={{
                            width: `${(data.vehicles.filter((v) => v.branch === branch && v.status === "available").length / Math.max(1, data.vehicles.filter((v) => v.branch === branch).length)) * 100}%`,
                          }}
                        />
                      </div>
                      <small>
                        {
                          data.vehicles.filter(
                            (v) =>
                              v.branch === branch && v.status === "available",
                          ).length
                        }{" "}
                        in service · Date availability checked per rental
                      </small>
                    </article>
                  ))}
                  <div className="mo-whatsapp-card">
                    <MessageCircle size={25} />
                    <h3>A conversation away.</h3>
                    <p>
                      Search this fleet from the WhatsApp panel and prepare a
                      vehicle shortlist for your customer.
                    </p>
                    <a href="http://localhost:3210/inbox">
                      Open agent workspace <ArrowUpRight size={16} />
                    </a>
                  </div>
                </section>
              </div>
              <section className="mo-panel">
                <div className="mo-panel-head">
                  <h2>Coming up</h2>
                  <span>Confirmed rentals</span>
                </div>
                <div className="mo-upcoming">
                  {data.rentals
                    .filter((b) => b.status === "confirmed")
                    .map((b) => (
                      <article key={b.public_id}>
                        <CalendarDays size={22} />
                        <div>
                          <b>{b.pickup_date.slice(0, 10)}</b>
                          <p>
                            {b.customer.name} · {b.vehicle.name}
                          </p>
                          <small>{b.pickup_location}</small>
                        </div>
                        <span className="mo-status confirmed">Pick-up</span>
                      </article>
                    ))}
                </div>
              </section>
            </>
          )}
          {tab !== "Overview" && (
            <div className="mo-toolbar">
              <label>
                <Search size={16} />
                <input
                  aria-label={`Search ${tab}`}
                  placeholder={`Search ${tab.toLowerCase()}…`}
                  value={query}
                  onChange={(e) => setQuery(e.target.value)}
                />
              </label>
              {tab === "Rentals" && (
                <>
                  <label>Hold (minutes)
                    <input type="number" min={1} max={10080} value={holdMinutes} onChange={(e) => setHoldMinutes(Number(e.target.value))} style={{width: 70}} />
                  </label>
                  <button disabled={busy || !Number.isInteger(holdMinutes) || holdMinutes < 1 || holdMinutes > 10080} onClick={() => void saveHoldSettings()}>Save hold setting</button>
                  <select
                    value={statusFilter}
                    onChange={(e) => setStatusFilter(e.target.value)}
                    aria-label="Filter rental status"
                  >
                    <option value="">All statuses</option>
                    {[
                      "requested",
                      "confirmed",
                      "active",
                      "completed",
                      "cancelled",
                      "expired",
                    ].map((s) => (
                      <option key={s}>{s}</option>
                    ))}
                  </select>
                  <button onClick={exportRentals}>
                    <Download size={15} />
                    Export CSV
                  </button>
                </>
              )}
              <span>
                {loading ? "Refreshing…" : "Connected to rental backend"}
              </span>
            </div>
          )}
          {tab === "Fleet" && (
            <div className="mo-fleet-grid">
              {data.vehicles
                .filter((v) =>
                  matches(v.name, v.reference, v.plate, v.branch, v.category),
                )
                .map((v) => (
                  <article className="mo-vehicle" key={v.public_id}>
                    <div>
                      <img src={v.image_url} alt={v.name} />
                      <span className={`mo-status ${v.status}`}>
                        {v.status}
                      </span>
                    </div>
                    <section>
                      <p>
                        {v.reference} · {v.branch}
                      </p>
                      <h2>{v.name}</h2>
                      <p>
                        {v.year} · {v.plate} · {v.seats} seats
                      </p>
                      <div className="mo-rates">
                        <span>
                          Daily<b>AED {cash(v.daily_rate)}</b>
                        </span>
                        <span>
                          Weekly<b>AED {cash(v.weekly_rate)}</b>
                        </span>
                        <span>
                          Monthly<b>AED {cash(v.monthly_rate)}</b>
                        </span>
                      </div>
                      <div className="mo-vehicle-bottom">
                        <span>{cash(v.odometer)} km</span>
                        <button
                          onClick={() => {
                            setEdit(v);
                            setModal("vehicle");
                            setError("");
                          }}
                        >
                          Edit vehicle <ArrowUpRight size={14} />
                        </button>
                      </div>
                    </section>
                  </article>
                ))}
            </div>
          )}
          {tab === "Rentals" && (
            <section className="mo-panel mo-table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Rental / customer</th>
                    <th>Vehicle</th>
                    <th>Rental dates</th>
                    <th>Total / deposit</th>
                    <th>Source</th>
                    <th>Status / action</th>
                  </tr>
                </thead>
                <tbody>
                  {rentals.map((b) => (
                    <tr key={b.public_id}>
                      <td>
                        <b>{b.reference}</b>
                        {b.customer.testing && <small style={{color:'#8a611b'}}>Testing-mode booking</small>}
                        <span>{b.customer.name}</span>
                        <small>{b.customer.phone}</small>
                        {b.customer.verification_status !== 'verified' || !b.customer.license_number || !b.customer.license_expires_at || b.customer.license_expires_at.slice(0,10) < b.return_date.slice(0,10) ? <small style={{color:'#a7351b'}}>Customer or licence needs verification before handover</small> : <small>Customer and licence verified for these dates</small>}
                        <button type="button" className="mo-inline-link" onClick={()=>{setEditCustomer(b.customer);setModal('customer');}}>Review rental customer</button>
                        {b.account_document_status && <><small style={{color: b.account_document_status.driving_licence==='approved' && b.account_document_status.identity==='approved' ? '#355a22' : '#a7351b'}}>Account uploads · Licence: {b.account_document_status.driving_licence} · ID/passport: {b.account_document_status.identity} · Visa: {b.account_document_status.visa} (if applicable)</small><button type="button" className="mo-inline-link" onClick={()=>setDocumentRental(b)}>Review account documents</button></>}
                      </td>
                      <td>
                        <b>{b.vehicle.name}</b>
                        <span>
                          {b.vehicle.branch} · {b.vehicle.plate}
                        </span>
                      </td>
                      <td>
                        <b>{b.pickup_date.slice(0, 10)}</b>
                        <span>to {b.return_date.slice(0, 10)}</span>
                        <small>Pick-up: {b.pickup_location}</small>
                        <small>Return: {b.return_location}</small>
                        {b.actual_return_branch && <small>Returned at: {b.actual_return_branch.name} · {b.return_odometer} km</small>}
                        {b.return_inspection && <small>Fuel/charge {b.return_inspection.fuel_percent}% · {b.return_inspection.damage_reported ? "Damage reported" : "No damage reported"} · {b.return_inspection.safe_to_rent ? "Passed readiness check" : "Not ready for rental"}{b.return_inspection.damage_details ? ` · ${b.return_inspection.damage_details}` : ""}</small>}
                        {b.returned_at && <button type="button" className="mo-inline-link" onClick={()=>setPhotoRental(b)}>Inspection photos</button>}
                      </td>
                      <td>
                        <b>AED {cash(b.total_amount)}</b>
                        <span>Deposit {b.deposit == null ? 'To be confirmed' : cash(b.deposit)}</span>
                        {b.price_snapshot?.extras?.map(extra=><small key={extra.id}>{extra.name} · {extra.quantity} {extra.billing==='day'?'day(s)':'rental'} · AED {cash(String(extra.total))}</small>)}
                        {b.price_snapshot?.vat_enabled!==undefined&&<small>VAT {b.price_snapshot.vat_enabled?'included in total':'not applied'} · AED {cash(String(b.price_snapshot.tax_amount||0))}</small>}
                        <small>{b.payment_status.replaceAll("_", " ")}</small>
                        <button type="button" className="mo-inline-link" onClick={()=>setPaymentRental(b)}>Manage payments</button>
                      </td>
                      <td>
                        <span className="mo-source">{b.sales_channel || b.source}{b.app_platform ? ` · ${b.app_platform}` : ''}</span>
                      </td>
                      <td>
                        <span className={`mo-status ${b.status}`}>
                          {b.status}
                        </span>
                        {b.status === "requested" && b.hold_expires_at && (
                          <small>Hold until {new Date(b.hold_expires_at).toLocaleString("en-AE", { timeZone: "Asia/Dubai", dateStyle: "medium", timeStyle: "short" })} Dubai time</small>
                        )}
                        {b.location_review_required && <><small style={{color:'#a7351b'}}>Location review required</small><button className="mo-refresh" onClick={()=>{setError("");setReviewing(b);}}>Review location</button></>}
                        {['requested','confirmed'].includes(b.status) && b.vehicle.status !== 'available' && <small style={{color:'#a7351b'}}>Vehicle out of service — review this booking</small>}
                        <div className="mo-rental-actions">
                          {b.status === "requested" && (
                            <button
                              disabled={busy}
                              onClick={() => void status(b, "confirmed")}
                            >
                              Confirm
                            </button>
                          )}
                          {b.status === "confirmed" && (
                            <button
                              disabled={busy}
                              onClick={() => void status(b, "active")}
                            >
                              Check out
                            </button>
                          )}
                          {['confirmed','active'].includes(b.status) && <button disabled={busy} onClick={()=>void sendConfirmation(b)}>Queue confirmation email</button>}
                          {b.status === "active" && (
                            <button
                              disabled={busy}
                              onClick={() => {setError("");setReturnDamage(false);setReturning(b);}}
                            >
                              Return car
                            </button>
                          )}
                          {["requested", "confirmed"].includes(b.status) && (
                            <button
                              className="cancel"
                              disabled={busy}
                              onClick={() => void status(b, "cancelled")}
                            >
                              Cancel
                            </button>
                          )}
                        </div>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
              {!rentals.length && (
                <p className="mo-no-data">No rentals match your search.</p>
              )}
            </section>
          )}
          {tab === "Customers" && (
            <>
            <section className="mo-panel mo-table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Customer</th>
                    <th>Contact</th>
                    <th>Type / nationality</th>
                    <th>License</th>
                    <th>Rentals</th>
                    <th>Verification</th>
                  </tr>
                </thead>
                <tbody>
                  {data.customers
                    .filter((c) =>
                      matches(c.name, c.phone, c.email, c.nationality),
                    )
                    .map((c) => (
                      <tr key={c.public_id}>
                        <td>
                          <b>{c.name}</b>
                          <small>Rental customer</small>
                        </td>
                        <td>
                          <b>{c.phone}</b>
                          <span>{c.email || "—"}</span>
                        </td>
                        <td>
                          <b>{c.type}</b>
                          <span>{c.nationality || "—"}</span>
                        </td>
                        <td>
                          <b>{c.license_number || "Pending"}</b>
                          <span>
                            {c.license_expires_at?.slice(0, 10) ||
                              "Expiry not supplied"}
                          </span>
                        </td>
                        <td>
                          <b>
                            {
                              data.rentals.filter((b) => b.customer.id === c.id)
                                .length
                            }
                          </b>
                          <button
                            className="mo-inline-link"
                            onClick={() => {
                              setTab("Rentals");
                              setQuery(c.phone);
                            }}
                          >
                            View history
                          </button>
                        </td>
                        <td>
                          <span
                            className={`mo-status ${c.verification_status}`}
                          >
                            {c.verification_status}
                          </span>
                          <br />
                          <button
                            className="mo-inline-link"
                            onClick={() => {
                              setEditCustomer(c);
                              setModal("customer");
                              setError("");
                            }}
                          >
                            Edit / verify documents
                          </button>
                        </td>
                      </tr>
                    ))}
                </tbody>
              </table>
            </section>
            {session && <CustomerAccounts token={session.token} organizationId={session.organization.id} query={query} />}
            </>
          )}
          <p className="mo-footer-note">
            Maestro demonstration · Fictional customer records and sample
            pricing · Payment labels are demonstration data
          </p>
        </div>
      </section>
      {photoRental && session && <div className="mo-modal-backdrop"><section className="mo-modal" role="dialog" aria-modal="true" aria-labelledby="photo-title"><header><h2 id="photo-title">Inspection photos · {photoRental.reference}</h2><button type="button" aria-label="Close" onClick={()=>setPhotoRental(null)}><X/></button></header><ReturnPhotos rentalId={photoRental.public_id} token={session.token} organizationId={session.organization.id}/></section></div>}
      {paymentRental && session && <div className="mo-modal-backdrop"><section className="mo-modal" role="dialog" aria-modal="true" aria-labelledby="payment-title"><header><h2 id="payment-title">Payments · {paymentRental.reference}</h2><button type="button" aria-label="Close" onClick={()=>setPaymentRental(null)}><X/></button></header><RentalPayments rentalId={paymentRental.public_id} reference={paymentRental.reference} session={session}/><button type="button" className="mo-inline-link" onClick={()=>setPaymentSettings(true)}>Configure payment methods</button></section></div>}
      {paymentSettings && session && <div className="mo-modal-backdrop"><section className="mo-modal" role="dialog" aria-modal="true" aria-labelledby="methods-title"><header><h2 id="methods-title">Payment methods</h2><button type="button" aria-label="Close" onClick={()=>{setPaymentSettings(false);setPaymentRental(null);}}><X/></button></header><PaymentMethodSettings session={session}/></section></div>}
      {documentRental?.website_account_id && session && <div className="mo-modal-backdrop"><section className="mo-modal" role="dialog" aria-modal="true" aria-labelledby="account-document-title"><header><h2 id="account-document-title">Account documents · {documentRental.reference}</h2><button type="button" aria-label="Close" onClick={()=>{setDocumentRental(null);void refresh();}}><X/></button></header><AccountDocumentReview accountId={documentRental.website_account_id} token={session.token} organizationId={session.organization.id}/></section></div>}
      {reviewing && <div className="mo-modal-backdrop"><section className="mo-modal" role="dialog" aria-modal="true" aria-labelledby="review-title"><header><h2 id="review-title">Review location · {reviewing.reference}</h2><button type="button" aria-label="Close" onClick={()=>setReviewing(null)}><X/></button></header><form className="mo-form" onSubmit={resolveReview}><p className="wide mo-helper">Vehicle location: {reviewing.vehicle.branch}. Requested pick-up: {reviewing.pickup_location}. Arrange any necessary transfer or customer changes, then record what was agreed.</p><label className="wide">Resolution notes<textarea required minLength={5} maxLength={1000} name="notes" rows={4}/></label>{error&&<p className="m-error wide" role="alert">{error}</p>}<button className="m-btn wide" disabled={busy}>Mark reviewed</button></form></section></div>}
      {returning && <div className="mo-modal-backdrop"><section className="mo-modal" role="dialog" aria-modal="true" aria-labelledby="return-title"><header><div><p className="m-eyebrow">VEHICLE RETURN</p><h2 id="return-title">Record return · {returning.reference}</h2></div><button type="button" aria-label="Close" onClick={()=>setReturning(null)}><X/></button></header><form className="mo-form" onSubmit={recordReturn}><p className="wide mo-helper">Record the actual branch, mileage and condition. If the vehicle is not ready to rent, it will be taken out of service and affected bookings must be reviewed.</p><label>Actual return branch<select required name="actual_return_branch_id" defaultValue=""><option value="" disabled>Select a branch</option>{rentalLocations.map(location=><option key={location.public_id} value={location.public_id}>{location.name}</option>)}</select></label><label>Odometer (km)<input required name="odometer" type="number" min={returning.vehicle.odometer} step="1" defaultValue={returning.vehicle.odometer}/></label><label>Fuel or charge level (%)<input name="fuel_percent" type="number" min="0" max="100" step="1" required placeholder="0–100"/></label><label>Ready for rental?<select name="safe_to_rent" required defaultValue=""><option value="" disabled>Select condition</option><option value="yes">Yes</option><option value="no">No — take out of service</option></select></label><label>Damage reported?<select value={returnDamage?"yes":"no"} onChange={e=>setReturnDamage(e.target.value==="yes")}><option value="no">No</option><option value="yes">Yes</option></select></label>{returnDamage&&<label className="wide">Damage details<textarea name="damage_details" required maxLength={2000} rows={3}/></label>}<label className="wide">Return notes (optional)<textarea name="notes" maxLength={2000} rows={3}/></label>{error&&<p className="m-error wide" role="alert">{error}</p>}<button className="m-btn wide" disabled={busy}>Record return</button></form></section></div>}
      {modal && (
        <div
          className="mo-modal-backdrop"
          onClick={(e) => {
            if (e.target === e.currentTarget) {
              setModal(null);
              setEdit(null);
            }
          }}
        >
          <section
            className="mo-modal"
            role="dialog"
            aria-modal="true"
            aria-label={
              modal === "vehicle"
                ? "Vehicle form"
                : modal === "customer"
                  ? "Customer form"
                  : "Rental request form"
            }
          >
            <header>
              <div>
                <p className="m-eyebrow">MAESTRO OPERATIONS</p>
                <h2>
                  {modal === "vehicle"
                    ? edit
                      ? "Edit vehicle"
                      : "Add vehicle"
                    : modal === "customer"
                      ? editCustomer
                        ? "Edit customer"
                        : "Add customer"
                      : "New rental request"}
                </h2>
              </div>
              <button
                onClick={() => {
                  setModal(null);
                  setEdit(null);
                }}
                aria-label="Close form"
              >
                <X />
              </button>
            </header>
            <form
              onSubmit={save}
              key={edit?.public_id || editCustomer?.public_id || modal}
              className="mo-form"
            >
              {modal === "vehicle" ? (
                <>
                  <label>
                    Reference
                    <input
                      name="reference"
                      defaultValue={edit?.reference}
                      placeholder="MRC-011"
                      required
                    />
                  </label>
                  <label>
                    Vehicle name
                    <input
                      name="name"
                      defaultValue={edit?.name}
                      placeholder="BMW 320i"
                      required
                    />
                  </label>
                  <label>
                    Brand
                    <input name="brand" defaultValue={edit?.brand} required />
                  </label>
                  <label>
                    Year
                    <input
                      name="year"
                      type="number"
                      min="2018"
                      max="2030"
                      defaultValue={edit?.year ?? ""}
                    />
                  </label>
                  <label>
                    Category
                    <select
                      name="category"
                      defaultValue={edit?.category ?? "Economy"}
                    >
                      {["Economy", "Sedan", "SUV", "Luxury", "Sports", "Pickup"].map(
                        (s) => (
                          <option key={s}>{s}</option>
                        ),
                      )}
                    </select>
                  </label>
                  <label>
                    Branch
                    <select
                      name="branch"
                      defaultValue={edit?.branch ?? ""}
                    >
                      <option value="">Not assigned</option>
                      {rentalLocations.map(location => <option key={location.public_id} value={location.name}>{location.name}</option>)}
                    </select>
                  </label>
                  <label>
                    Plate
                    <input
                      name="plate"
                      defaultValue={edit?.plate}
                      placeholder="Not assigned"
                    />
                  </label>
                  <label>
                    Color
                    <input
                      name="color"
                      defaultValue={edit?.color ?? "White"}
                      required
                    />
                  </label>
                  <label>
                    Seats
                    <input
                      name="seats"
                      type="number"
                      min="2"
                      max="9"
                      defaultValue={edit?.seats ?? ""}
                    />
                  </label>
                  <label>
                    Minimum rental days
                    <input name="minimum_rental_days" type="number" min="1" max="366" defaultValue={edit?.minimum_rental_days ?? 1} required />
                  </label>
                  <label>
                    Requests when unavailable
                    <select name="automatic_alternative_requests" defaultValue={edit?.automatic_alternative_requests == null ? 'default' : edit.automatic_alternative_requests ? 'enabled' : 'disabled'}>
                      <option value="default">Use fleet default</option>
                      <option value="enabled">Accept requests without availability warning</option>
                      <option value="disabled">Show warning and ask for similar car</option>
                    </select>
                    <small>Unavailable vehicles are never reserved twice; staff arrange a suitable car.</small>
                  </label>
                  <label>
                    Daily rate (AED)
                    <input
                      name="daily_rate"
                      type="number"
                      min="1"
                      step="0.01"
                      defaultValue={edit?.daily_rate ?? 99}
                      required
                    />
                  </label>
                  <label>
                    Weekly rate (AED)
                    <input
                      name="weekly_rate"
                      type="number"
                      min="1"
                      step="0.01"
                      defaultValue={edit?.weekly_rate ?? 620}
                      required
                    />
                  </label>
                  <label>
                    Monthly rate (AED)
                    <input
                      name="monthly_rate"
                      type="number"
                      min="1"
                      step="0.01"
                      defaultValue={edit?.monthly_rate ?? 1999}
                      required
                    />
                  </label>
                  <label>
                    Deposit (AED)
                    <input
                      name="deposit"
                      type="number"
                      min="0"
                      defaultValue={edit?.deposit ?? ""}
                    />
                  </label>
                  <label>
                    Status
                    <select
                      name="status"
                      defaultValue={edit?.status ?? "available"}
                    >
                      <option value="catalog">Available for booking — details incomplete</option>
                      <option value="available">Available / in service</option>
                      <option value="maintenance">Maintenance</option>
                      <option value="inactive">Inactive</option>
                    </select>
                  </label>
                  <label>Daily distance allowance (km)<input name="daily_km" type="number" min="0" defaultValue={edit?.daily_km ?? ""} /></label>
                  <label>Body style<input name="body_style" defaultValue={edit?.body_style ?? ''} /></label>
                  <label>Doors<input name="doors" type="number" min="1" max="20" defaultValue={edit?.doors ?? ''} /></label>
                  <label>Engine<input name="engine" defaultValue={edit?.engine ?? ''} /></label>
                  <label>Interior colour<input name="interior_color" defaultValue={edit?.interior_color ?? ''} /></label>
                  <label>Transmission<input name="transmission" defaultValue={edit?.transmission ?? ''} /></label>
                  <label>Fuel<input name="fuel" defaultValue={edit?.fuel ?? ''} /></label>
                  <label className="wide">Description<textarea name="description" defaultValue={edit?.description ?? ''} rows={4} /></label>
                  <label className="wide">Arabic description<textarea name="description_ar" dir="rtl" lang="ar" defaultValue={edit?.description_ar ?? ''} rows={4} /></label>
                  <label className="wide">Features in English<textarea name="features" defaultValue={(edit?.features || []).join('\n')} rows={4} /><small>One feature per line.</small></label>
                  <label className="wide">Features in Arabic<textarea name="features_ar" dir="rtl" lang="ar" defaultValue={(edit?.features_ar || []).join('\n')} rows={4} /><small>One translated feature per line.</small></label>
                  <VehicleMediaEditor key={edit?.public_id || 'new'} session={session} images={edit?.image_gallery || []} mainImage={edit?.image_url || '/assets/maestro/mg.jpg'} listingImage={edit?.listing_image_url || ''} video={edit?.video_url || ''} onBusyChange={setMediaBusy} />
                  {edit && session && <VehicleMaintenance key={edit.public_id} vehicleId={edit.public_id} session={session} />}
                  {edit && session && <VehicleSeasonRates key={`rates-${edit.public_id}`} vehicleId={edit.public_id} session={session} />}
                  {edit && session && <VehicleDurationDiscounts key={`discounts-${edit.public_id}`} vehicleId={edit.public_id} session={session} />}
                </>
              ) : modal === "customer" ? (
                <>
                  <label>
                    Full name
                    <input
                      name="name"
                      defaultValue={editCustomer?.name}
                      required
                    />
                  </label>
                  <label>
                    Phone
                    <PhoneInput name="phone" defaultValue={editCustomer?.phone} required />
                  </label>
                  <label>
                    Email
                    <input
                      name="email"
                      type="email"
                      defaultValue={editCustomer?.email}
                    />
                  </label>
                  <label>
                    Nationality
                    <input
                      name="nationality"
                      defaultValue={editCustomer?.nationality}
                    />
                  </label>
                  <label>
                    Customer type
                    <select
                      name="type"
                      defaultValue={editCustomer?.type ?? "resident"}
                    >
                      <option value="resident">Resident</option>
                      <option value="tourist">Tourist</option>
                      <option value="corporate">Corporate</option>
                    </select>
                  </label>
                  <label>
                    Verification
                    <select
                      name="verification_status"
                      defaultValue={
                        editCustomer?.verification_status ?? "pending"
                      }
                    >
                      <option value="pending">Pending</option>
                      <option value="verified">Verified (demo)</option>
                    </select>
                  </label>
                  <label>
                    License number
                    <input
                      name="license_number"
                      defaultValue={editCustomer?.license_number}
                    />
                  </label>
                  <label>
                    License expiry
                    <input
                      name="license_expires_at"
                      type="date"
                      defaultValue={editCustomer?.license_expires_at?.slice(
                        0,
                        10,
                      )}
                    />
                  </label>
                  {editCustomer && session && <CustomerDocuments customerId={editCustomer.public_id} token={session.token} organizationId={session.organization.id} />}
                </>
              ) : (
                <>
                  <label className="wide">
                    Customer
                    <select name="customer_id" required>
                      <option value="">Choose a customer</option>
                      {data.customers.map((c) => (
                        <option key={c.public_id} value={c.public_id}>
                          {c.name} · {c.phone}
                        </option>
                      ))}
                    </select>
                  </label>
                  <label className="wide">
                    Vehicle
                    <select name="vehicle_id" required>
                      <option value="">Choose a vehicle</option>
                      {data.vehicles
                        .filter((v) => v.status === "available")
                        .map((v) => (
                          <option key={v.public_id} value={v.public_id}>
                            {v.name} · {v.branch} · AED {v.daily_rate}/day
                          </option>
                        ))}
                    </select>
                  </label>
                  <label>
                    Pick-up date
                    <input name="pickup_date" type="date" required />
                  </label>
                  <label>
                    Return date
                    <input name="return_date" type="date" required />
                  </label>
                  <label>
                    Rate period
                    <select name="rate_period">
                      <option value="daily">Daily</option>
                      <option value="weekly">Weekly (7-day blocks)</option>
                      <option value="monthly">Monthly (30-day blocks)</option>
                    </select>
                  </label>
                  <label>
                    Coupon code (optional)
                    <input name="coupon_code" maxLength={40} placeholder="Coupon or voucher" />
                  </label>
                  <label>
                    Booking channel
                    <select name="sales_channel" defaultValue="staff"><option value="staff">Staff / other</option><option value="phone">Phone</option><option value="whatsapp">WhatsApp</option><option value="walk_in">Walk-in</option></select>
                  </label>
                  <label>
                    Pick-up location
                    <select name="pickup_location">
                      <option>Dubai branch</option>
                      <option>Abu Dhabi branch</option>
                      <option>Hotel delivery</option>
                      <option>Airport delivery</option>
                    </select>
                  </label>
                  <p className="wide mo-helper">
                    Availability and prices are validated by the backend. A new
                    rental starts as a request. Verify customer documents and the driving licence before vehicle handover. A booking can be confirmed while documents are pending.
                  </p>
                </>
              )}
              {error && (
                <p className="m-error wide" role="alert">
                  {error}
                </p>
              )}
              <button className="m-btn wide" disabled={busy || mediaBusy}>
                {busy
                  ? "Saving…"
                  : "Save " + (modal === "rental" ? "request" : modal)}
                <Check size={17} />
              </button>
            </form>
          </section>
        </div>
      )}
    </div>
  );
}
