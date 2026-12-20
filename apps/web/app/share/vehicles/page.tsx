"use client";
import { useEffect, useState } from "react";
import Link from "next/link";
import {
  ArrowUpRight,
  CarFront,
  Users,
  MapPin,
  ShieldCheck,
} from "lucide-react";
import "../../maestro.css";
import type { Vehicle } from "../../HomeClient";
export default function Shortlist() {
  const [cars, setCars] = useState<Vehicle[]>([]),
    [error, setError] = useState(""),
    [loading, setLoading] = useState(true),
    [dates, setDates] = useState("");
  useEffect(() => {
    const params = new URLSearchParams(location.search);
    const q = new URLSearchParams();
    for (const k of ["ids", "pickup_date", "return_date"])
      if (params.get(k)) q.set(k, params.get(k)!);
    if (!q.get("ids")) {
      setError("This shortlist link is missing its vehicles.");
      setLoading(false);
      return;
    }
    setDates(
      [q.get("pickup_date"), q.get("return_date")].filter(Boolean).join(" → "),
    );
    fetch(`/backend/api/v1/rental/vehicles?${q}`)
      .then(async (r) => {
        const p = await r.json();
        if (!r.ok) throw Error(p.message);
        setCars(p.data);
      })
      .catch((e) => setError(e.message || "Could not load shortlist."))
      .finally(() => setLoading(false));
  }, []);
  return (
    <div className="maestro-site">
      <header className="m-nav">
        <Link href="/">
          <img src="/assets/maestro/logo.png" alt="Maestro" />
        </Link>
        <Link href="/" className="m-btn small">
          Explore the fleet <ArrowUpRight size={16} />
        </Link>
      </header>
      <main className="m-container m-fleet">
        <p className="m-eyebrow">SELECTED JUST FOR YOU</p>
        <h2 style={{ margin: "15px 0" }}>
          Your next <em>drive.</em>
        </h2>
        <p style={{ fontSize: 12, color: "#89977c", marginBottom: 30 }}>
          Your Maestro vehicle shortlist {dates && `· ${dates}`}
        </p>
        {error && <p className="m-error">{error}</p>}
        {loading ? (
          <p>Checking vehicle availability…</p>
        ) : (
          <div className="m-car-grid">
            {cars.map((v) => (
              <article className="m-car" key={v.id}>
                <div className="m-car-photo">
                  <img src={v.image_url} alt={v.name} />
                  <span className="m-car-category">{v.category}</span>
                </div>
                <div className="m-car-body">
                  <p className="m-car-location">
                    <MapPin size={12} />
                    {v.branch} · {v.year}
                  </p>
                  <h3>{v.name}</h3>
                  <div className="m-car-specs">
                    <span>
                      <Users size={14} />
                      {v.seats} seats
                    </span>
                    <span>{v.transmission}</span>
                  </div>
                  <p style={{ fontSize: 13 }}>
                    AED{" "}
                    <strong>{Number(v.daily_rate).toLocaleString()}/day</strong>
                  </p>
                  {v.quote && (
                    <p style={{ fontSize: 11, marginTop: 10 }}>
                      Estimated rental total: AED{" "}
                      {v.quote.total_amount.toLocaleString()} incl. VAT
                    </p>
                  )}
                  <p
                    style={{
                      fontSize: 10,
                      color: "#a0ab91",
                      margin: "12px 0 20px",
                    }}
                  >
                    Refundable deposit: AED {Number(v.deposit).toLocaleString()}{" "}
                    extra
                  </p>
                  <Link
                    className="m-btn small"
                    href={`/?${new URLSearchParams({ vehicle: v.id, ...(dates ? { pickup_date: new URLSearchParams(typeof window !== "undefined" ? window.location.search : "").get("pickup_date")!, return_date: new URLSearchParams(typeof window !== "undefined" ? window.location.search : "").get("return_date")! } : {}) })}#fleet`}
                  >
                    Request this vehicle <ArrowUpRight size={16} />
                  </Link>
                </div>
              </article>
            ))}
          </div>
        )}
        {!loading && !cars.length && !error && (
          <div className="m-empty">
            <CarFront />
            <h3>These vehicles are no longer available for your dates.</h3>
            <Link href="/" className="m-btn">
              Find another drive
            </Link>
          </div>
        )}
        <p className="m-demo-note">
          Demo rates · Availability rechecked when requesting · No payment
          collected
        </p>
      </main>
    </div>
  );
}
