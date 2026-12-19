"use client";
import Link from "next/link";
import { useEffect, useState } from "react";
import {
  ArrowRight,
  Building2,
  Globe2,
  Mail,
  Menu,
  MapPin,
  Phone,
} from "lucide-react";

export function MarketingHeader() {
  const [signedIn, setSignedIn] = useState(false);
  useEffect(() => { setSignedIn(Boolean(sessionStorage.getItem("logisti-account-session"))); }, []);
  const accountHref = signedIn ? "/account" : "/login";
  return (
    <>
      <div className="topline">
        <span>Warehouse space and logistics solutions across the UAE</span>
        <span>
          <Mail size={14} /> info@logisti.ae
        </span>
      </div>
      <header className="marketing-header">
        <Link className="logo-button" href="/" aria-label="LOGISTI home">
          <img src="/assets/logo.png" alt="LOGISTI" />
        </Link>
      <nav className="desktop-nav" aria-label="Main navigation">
          <Link href="/warehouses">Find a warehouse</Link>
          <Link href="/services">Services</Link>
          <Link href="/how-it-works">How it works</Link>
          <Link href="/about">About</Link>
          <Link href="/blog">Insights</Link>
        </nav>
      <details className="mobile-nav">
        <summary><Menu size={21}/> Menu</summary>
        <nav aria-label="Mobile navigation">
          <Link href="/warehouses">Find a warehouse</Link><Link href="/services">Services</Link><Link href="/how-it-works">How it works</Link><Link href="/about">About</Link><Link href="/blog">Insights</Link><Link href="/contact">Contact us</Link><Link href={accountHref}>My Account</Link>
        </nav>
      </details>
        <div className="marketing-actions">
          <Link className="button primary" href={accountHref}>
            My Account <ArrowRight size={17} />
          </Link>
        </div>
      </header>
    </>
  );
}

export function MarketingFooter() {
  return (
    <footer className="site-footer">
      <div className="footer-grid">
        <div className="footer-brand">
          <img src="/assets/logo.png" alt="LOGISTI" />
          <p>
            Flexible warehouse discovery and logistics support for businesses
            growing across the UAE.
          </p>
          <span className="footer-location">
            <MapPin size={17} /> United Arab Emirates
          </span>
        </div>
        <div>
          <h3>Explore</h3>
          <Link href="/warehouses">Find a warehouse</Link>
          <Link href="/services">Services</Link>
          <Link href="/how-it-works">How it works</Link>
          <Link href="/partner">Partner with us</Link>
        </div>
        <div>
          <h3>Company</h3>
          <Link href="/about">About LOGISTI</Link>
          <Link href="/blog">Insights</Link>
          <Link href="/faq">Frequently asked questions</Link>
          <Link href="/contact">Contact</Link>
          <Link href="/account">My account</Link>
        </div>
        <div>
          <h3>Talk to our team</h3>
          <a href="mailto:info@logisti.ae">
            <Mail size={16} /> info@logisti.ae
          </a>
          <a href="tel:+97143881244">
            <Phone size={16} /> +971 4 388 1244
          </a>
          <p>
            Sunday–Thursday
            <br />
            9:00 AM–6:00 PM
          </p>
        </div>
      </div>
      <div className="footer-bottom">
        <span>© 2026 LOGISTI. All rights reserved.</span>
        <span><Link href="/privacy">Privacy</Link> · <Link href="/terms">Terms</Link></span>
      </div>
    </footer>
  );
}

export function MarketingShell({ children }: { children: React.ReactNode }) {
  return (
    <>
      <MarketingHeader />
      <main className="marketing-main">{children}</main>
      <MarketingFooter />
    </>
  );
}

export function PageHero({
  eyebrow,
  title,
  description,
  image = "ambient.jpg",
  children,
}: {
  eyebrow: string;
  title: string;
  description: string;
  image?: string;
  children?: React.ReactNode;
}) {
  return (
    <section className="page-hero">
      <div className="page-hero-copy">
        <span className="kicker">{eyebrow}</span>
        <h1>{title}</h1>
        <p>{description}</p>
        {children}
      </div>
      <div className="page-hero-image">
        <img
          src={`/assets/${image}`}
          alt="Warehouse and logistics operations"
        />
        <span>
          <Building2 size={20} /> LOGISTI UAE
        </span>
      </div>
    </section>
  );
}

export function CtaBand({
  title = "Tell us what your business needs",
  text = "Share your location, storage type, capacity and timing. Our team will help you identify suitable options.",
}: {
  title?: string;
  text?: string;
}) {
  return (
    <section className="cta-band">
      <div>
        <span className="kicker">START A CONVERSATION</span>
        <h2>{title}</h2>
        <p>{text}</p>
      </div>
      <Link className="button primary" href="/contact">
        Talk to our team <ArrowRight size={18} />
      </Link>
    </section>
  );
}
