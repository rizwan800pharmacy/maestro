"use client";

import { FormEvent, useEffect, useState } from "react";
import Link from "next/link";
import { ContactEnquiryForm } from "../../components/ContactEnquiryForm";
import {
  ArrowLeft,
  Check,
  MapPin,
  ShieldCheck,
  Star,
  Warehouse as WarehouseIcon,
} from "lucide-react";
import {
  MarketingFooter,
  MarketingHeader,
} from "../../components/MarketingShell";

type Warehouse = {
  id: string;
  reference: string;
  name: string;
  supplier_name: string;
  country: string;
  emirate: string;
  city: string;
  address?: string;
  description?: string;
  storage_type: string;
  total_capacity_sqm: string;
  available_capacity_sqm: string;
  indicative_rate: string | null;
  rate_period: string;
  operation_type?: string;
  storage_categories?: string[];
  services?: string[];
  air_conditioned?: boolean;
  fire_safety_system?: boolean;
  security_24_7?: boolean;
  backup_power?: boolean;
  pallet_positions?: number;
  loading_docks?: number;
  operating_hours?: string;
  inbound_handling_fee?: string;
  outbound_handling_fee?: string;
  handling_fee?: string;
  other_charges?: string;
  price_unit?: string;
  clear_height?: string;
  clear_height_unit?: string;
  warehouse_area?: string;
  warehouse_area_unit?: string;
  open_storage_area?: string;
  open_storage_area_unit?: string;
  security_features?: string[];
  certifications?: string[];
  carrier_types?: string[];
  image_urls?: string[];
  video_urls?: string[];
  documents?: Array<{ public_id: string; name: string; type: string; url: string; expires_at?: string | null }>;
  latitude?: string;
  longitude?: string;
  rating?: number | null;
  review_count?: number;
  reviews?: Array<{
    rating: number;
    title?: string;
    comment?: string;
    created_at: string;
  }>;
};

export default function WarehousePage({
  params,
}: {
  params: Promise<{ id: string }>;
}) {
  const [item, setItem] = useState<Warehouse | null>(null),
    [error, setError] = useState(""),
    [busy, setBusy] = useState(false),
    [success, setSuccess] = useState("");
  const [authPrompt, setAuthPrompt] = useState(false);
  const [showInterest, setShowInterest] = useState(false);
  const [action, setAction] = useState<"offer" | "booking" | null>(null);
  const [defaults, setDefaults] = useState({
    quantity: "",
    from: "",
    until: "",
  });
  useEffect(() => {
    const query = new URLSearchParams(location.search),
      raw = query.get("quantity") ?? "";
    setDefaults({
      quantity:
        query.get("unit") === "sq_ft" && raw
          ? String(Math.ceil(Number(raw) / 10.7639))
          : raw,
      from: query.get("required_from") ?? "",
      until: query.get("required_until") ?? "",
    });
    params.then(({ id }) =>
      fetch(`/backend/api/v1/warehouses/${encodeURIComponent(id)}`)
        .then(async (response) => {
          const payload = await response.json();
          if (!response.ok)
            throw new Error(payload.message ?? "Warehouse not found.");
          setItem(payload.data);
        })
        .catch((reason) =>
          setError(
            reason instanceof Error
              ? reason.message
              : "Unable to load warehouse.",
          ),
        ),
    );
  }, [params]);
  useEffect(() => {
    if (
      !item ||
      new URLSearchParams(location.search).get("resume") !== "request"
    )
      return;
    const pending = sessionStorage.getItem("logisti-pending-warehouse-request"),
      raw = sessionStorage.getItem("logisti-account-session");
    if (!pending || !raw) return;
    const saved = JSON.parse(pending),
      session = JSON.parse(raw);
    if (
      saved.warehouse !== item.id ||
      session.organization?.type !== "customer"
    )
      return;
    sessionStorage.removeItem("logisti-pending-warehouse-request");
    void submitAction(saved.action, saved.values, session.token);
  }, [item]);
  async function requestSpace(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!item || !action) return;
    const raw = sessionStorage.getItem("logisti-account-session"),
      values = Object.fromEntries(new FormData(event.currentTarget));
    if (!raw || JSON.parse(raw).organization?.type !== "customer") {
      sessionStorage.setItem(
        "logisti-pending-warehouse-request",
        JSON.stringify({ warehouse: item.id, action, values }),
      );
      setAuthPrompt(true);
      return;
    }
    await submitAction(action, values, JSON.parse(raw).token);
  }
  async function submitAction(kind: "offer" | "booking", values: Record<string, unknown>, token: string) {
    if (!item) return;
    setBusy(true);
    setError("");
    try {
      const endpoint = kind === "offer" ? "counter-offers" : "bookings";
      const response = await fetch(`/backend/api/v1/account/warehouses/${encodeURIComponent(item.id)}/${endpoint}`, {
        method: "POST",
        headers: {
          Accept: "application/json",
          "Content-Type": "application/json",
          Authorization: `Bearer ${token}`,
        },
        body: JSON.stringify(values),
      });
      const payload = await response.json();
      if (!response.ok)
        throw new Error(
          Object.values(payload.errors ?? {})
            .flat()
            .join(" ") ||
            payload.message ||
            `Unable to ${kind === "offer" ? "send counter offer" : "request booking"}.`,
        );
      setSuccess(`${kind === "offer" ? "Counter offer" : "Booking request"} ${payload.data.reference} was received.`);
      setAction(null);
      history.replaceState(null, "", location.pathname);
    } catch (reason) {
      setError(
        reason instanceof Error ? reason.message : "Unable to complete this action.",
      );
    } finally {
      setBusy(false);
    }
  }
  function openAuth(mode: "login" | "signup") {
    sessionStorage.removeItem("logisti-account-session");
    const next = `/warehouses/${encodeURIComponent(item!.reference)}?resume=request`;
    location.assign(`/login?mode=${mode}&next=${encodeURIComponent(next)}`);
  }
  if (error && !item)
    return (
      <>
        <MarketingHeader />
        <main className="account-page">
          <div className="cms-notice">{error}</div>
          <Link href="/?view=search">Return to search</Link>
        </main>
        <MarketingFooter />
      </>
    );
  if (!item)
    return (
      <>
        <MarketingHeader />
        <main className="account-page">
          <p>Loading warehouse details…</p>
        </main>
        <MarketingFooter />
      </>
    );
  const fallback = `/assets/${item.storage_type === "cold" || item.storage_type === "frozen" ? "cold.jpg" : item.storage_type === "open_yard" ? "yard.jpg" : "ambient.jpg"}`;
  const images = item.image_urls?.length ? item.image_urls : [fallback];
  const features = [
    `${item.storage_type.replaceAll("_", " ")} storage`,
    item.operation_type?.replaceAll("_", " "),
    item.air_conditioned && "Air conditioned",
    item.fire_safety_system && "Fire safety system",
    item.security_24_7 && "24/7 security",
    item.backup_power && "Backup power",
    ...(item.storage_categories ?? []).map((v) => v.replaceAll("_", " ")),
    ...(item.services ?? []).map((v) => v.replaceAll("_", " ")),
  ].filter(Boolean) as string[];
  return (
    <>
      <MarketingHeader />
      <main className="account-page">
        <Link className="button plain" href="/?view=search">
          <ArrowLeft size={17} />
          Back to search
        </Link>
        <div className="account-grid warehouse-detail-page">
          <section className="account-panel">
            <div className="detail-gallery">
              {images.map((image, index) => (
                <img
                  key={image}
                  className={index === 0 ? "detail-photo" : "detail-thumb"}
                  src={image}
                  alt={`${item.name} warehouse ${index + 1}`}
                />
              ))}
            </div>
            {item.video_urls?.map((video) => (
              <video
                key={video}
                className="detail-video"
                controls
                preload="metadata"
                src={video}
              />
            ))}
            {item.documents?.length ? <div className="detail-documents"><h3>Supplier documents</h3>{item.documents.map((document) => <a key={document.public_id} href={document.url} target="_blank" rel="noreferrer">{document.name} · {document.type}</a>)}</div> : null}
            <div className="detail-body">
              <span className="badge green">Published</span>
              <h1>{item.name}</h1>
              <p>
                <MapPin size={16} />{" "}
                  {item.address || `${item.city}, ${item.emirate}, ${item.country}`} ·{" "}
                {item.reference}
              </p>
              {item.rating && (
                <p>
                  <Star size={16} fill="currentColor" /> {item.rating} from{" "}
                  {item.review_count} verified review
                  {item.review_count === 1 ? "" : "s"}
                </p>
              )}
              <div className="detail-grid">
                <div>
                  <small>Available capacity</small>
                  <strong>
                    {Number(item.available_capacity_sqm).toLocaleString()} sqm
                  </strong>
                </div>
                <div>
                  <small>Total capacity</small>
                  <strong>
                    {Number(item.total_capacity_sqm).toLocaleString()} sqm
                  </strong>
                </div>
                <div>
                  <small>Indicative rate</small>
                  <strong>
                    {item.indicative_rate
                      ? `AED ${Number(item.indicative_rate).toLocaleString()}`
                      : "Price on request"}
                  </strong>
                  {item.indicative_rate && (
                    <small>
                      per {item.price_unit?.replaceAll("_", " ") || "sqm"} per{" "}
                      {item.rate_period}
                    </small>
                  )}
                </div>
              </div>
              <h2>Movement and other charges</h2>
              <div className="detail-grid">
                <div>
                  <small>Inbound / movement</small>
                  <strong>
                    AED{" "}
                    {Number(
                      item.inbound_handling_fee || item.handling_fee || 0,
                    ).toLocaleString()}
                  </strong>
                </div>
                <div>
                  <small>Outbound / movement</small>
                  <strong>
                    AED{" "}
                    {Number(
                      item.outbound_handling_fee || item.handling_fee || 0,
                    ).toLocaleString()}
                  </strong>
                </div>
                <div>
                  <small>Other charges</small>
                  <strong>
                    AED {Number(item.other_charges || 0).toLocaleString()}
                  </strong>
                </div>
              </div>
              <h2>Warehouse information</h2>
              {item.description && <p>{item.description}</p>}
              <div className="detail-grid">
                <div>
                  <small>Clear height</small>
                  <strong>
                    {item.clear_height || "—"} {item.clear_height_unit || ""}
                  </strong>
                </div>
                <div>
                  <small>Closed area</small>
                  <strong>
                    {item.warehouse_area || "—"}{" "}
                    {item.warehouse_area_unit || ""}
                  </strong>
                </div>
                <div>
                  <small>Open area</small>
                  <strong>
                    {item.open_storage_area || "—"}{" "}
                    {item.open_storage_area_unit || ""}
                  </strong>
                </div>
              </div>
              <h2>Services and facilities</h2>
              <div className="amenities">
                {features.map((feature) => (
                  <span key={feature}>
                    <Check size={16} />
                    {feature}
                  </span>
                ))}
                <span>
                  <ShieldCheck size={16} />
                  Published by LOGISTI
                </span>
                <span>
                  <WarehouseIcon size={16} />
                  {item.supplier_name}
                </span>
              </div>
              <h2>Security</h2>
              <div className="amenities">
                {(item.security_features || []).map((value) => (
                  <span key={value}>
                    <ShieldCheck size={16} />
                    {value.replaceAll("_", " ")}
                  </span>
                ))}
                {!(item.security_features || []).length && (
                  <span>Confirmed during quotation review</span>
                )}
              </div>
              <h2>Carrier and load types</h2>
              <div className="amenities">
                {(item.carrier_types || []).map((value) => <span key={value}><Check size={16}/>{value.replaceAll("_", " ")}</span>)}
                {!(item.carrier_types || []).length && <span>Confirmed during booking review</span>}
              </div>
              <h2>Certifications</h2>
              <div className="amenities">
                {(item.certifications || []).map((value) => (
                  <span key={value}>
                    <Check size={16} />
                    {value.replaceAll("_", " ")}
                  </span>
                ))}
                {!(item.certifications || []).length && (
                  <span>No certifications listed</span>
                )}
              </div>
              {(item.pallet_positions ||
                item.loading_docks ||
                item.operating_hours) && (
                <p>
                  {item.pallet_positions
                    ? `${item.pallet_positions} pallet positions · `
                    : ""}
                  {item.loading_docks
                    ? `${item.loading_docks} loading docks · `
                    : ""}
                  {item.operating_hours || ""}
                </p>
              )}
              {item.latitude && item.longitude && (
                <section className="warehouse-map-panel">
                  <h2>Location</h2>
                  <iframe title={`${item.name} location`} loading="lazy" src={`https://www.google.com/maps?q=${item.latitude},${item.longitude}&output=embed`} />
                  <a
                    className="button secondary"
                    target="_blank"
                    rel="noreferrer"
                    href={`https://www.google.com/maps/search/?api=1&query=${item.latitude},${item.longitude}`}
                  >
                    Open location in Maps
                  </a>
                </section>
              )}
              {item.reviews?.length ? (
                <>
                  <h2>Customer reviews</h2>
                  {item.reviews.map((review, index) => (
                    <article
                      className="warehouse-review"
                      key={`${review.created_at}-${index}`}
                    >
                      <b>
                        {"★".repeat(review.rating)}
                        {"☆".repeat(5 - review.rating)} {review.title || ""}
                      </b>
                      {review.comment && <p>{review.comment}</p>}
                    </article>
                  ))}
                </>
              ) : null}
              <p>
                Final availability and commercial terms are confirmed during
                quotation review.
              </p>
            </div>
          </section>
          <aside className="account-panel">
            <span className="kicker">REQUEST THIS SPACE</span>
            <h2>Choose your next step</h2>
            <p>
              Negotiate the commercial total or request this warehouse for your selected dates.
            </p>
            <div className="warehouse-action-choice">
              <button className="button primary warehouse-interest-action" onClick={() => { setShowInterest(true); setAction(null); setSuccess(""); setError(""); }}>Show interest</button>
              <button className={`button ${action === "offer" ? "primary" : "secondary"}`} onClick={() => { setShowInterest(false); setAction("offer"); setSuccess(""); setError(""); }}>Send Counter Offer</button>
              <button className={`button ${action === "booking" ? "primary" : "secondary"}`} onClick={() => { setShowInterest(false); setAction("booking"); setSuccess(""); setError(""); }}>Request Booking</button>
            </div>
            {showInterest ? <ContactEnquiryForm warehouse={{ id: item.id, name: item.name, reference: item.reference }} /> : success ? (
              <div className="inline-notice" role="status">
                {success}
                <br />
                <Link href="/account">Open your account</Link>
              </div>
            ) : action ? (
              <form
                key={`${defaults.quantity}-${defaults.from}-${defaults.until}`}
                className="cms-drawer-form warehouse-request-form"
                onSubmit={requestSpace}
              >
                <label>
                  Required capacity (sqm)
                  <input
                    name="capacity_sqm"
                    type="number"
                    min="1"
                    max={item.available_capacity_sqm}
                    defaultValue={defaults.quantity}
                    required
                  />
                </label>
                <label>
                  Required from
                  <input
                    name="start_date"
                    type="date"
                    defaultValue={defaults.from}
                    required
                  />
                </label>
                <label>
                  Required until
                  <input
                    name="end_date"
                    type="date"
                    min={defaults.from}
                    defaultValue={defaults.until}
                    required
                  />
                </label>
                {action === "offer" && <label>Proposed total (AED)<input name="proposed_amount" type="number" min="1" step="0.01" required /></label>}
                <label>
                  Goods description
                  <textarea name="goods_description" rows={3} />
                </label>
                <label>
                  Message to supplier
                  <textarea name="message" rows={3} />
                </label>
                {error && (
                  <p className="form-error" role="alert">
                    {error}
                  </p>
                )}
                <button className="button primary" disabled={busy}>
                  {busy ? "Submitting…" : action === "offer" ? "Send Counter Offer" : "Request Booking"}
                </button>
              </form>
            ) : <p className="inline-notice">Select an option above to get started.</p>}
          </aside>
        </div>
      </main>
      {authPrompt && (
        <div
          className="customer-auth-backdrop"
          role="presentation"
          onMouseDown={(event) => {
            if (event.target === event.currentTarget) setAuthPrompt(false);
          }}
        >
          <section
            className="customer-auth-dialog"
            role="dialog"
            aria-modal="true"
            aria-labelledby="customer-auth-title"
          >
            <span className="kicker">CUSTOMER ACTION</span>
            <h2 id="customer-auth-title">{action === "offer" ? "Send Counter Offer" : "Request Booking"}</h2>
            <p>
              This action needs a customer account. Log in with an existing
              customer account or create a new one.
            </p>
            <div className="customer-auth-actions">
              <button
                className="button plain"
                onClick={() => setAuthPrompt(false)}
              >
                Not now
              </button>
              <button
                className="button secondary"
                onClick={() => openAuth("login")}
              >
                Log in
              </button>
              <button
                className="button primary"
                onClick={() => openAuth("signup")}
              >
                Sign up
              </button>
            </div>
          </section>
        </div>
      )}
      <MarketingFooter />
    </>
  );
}
