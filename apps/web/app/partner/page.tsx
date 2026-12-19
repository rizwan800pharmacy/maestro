import Link from 'next/link';
import { Check } from 'lucide-react';
import { MarketingShell, PageHero } from '../components/MarketingShell';

const steps = [
  ['01', 'Verify your contact', 'Continue with an email or mobile verification code. Existing suppliers return directly to their workspace.'],
  ['02', 'Create your company profile', 'Choose warehouse provider and provide the company and contact information required for onboarding.'],
  ['03', 'Add your warehouse', 'Describe its location, capacity, storage classes, services, rates and documents.'],
  ['04', 'Submit for review', 'See the listing status and respond to requested revisions before publication.'],
];

export default function PartnerPage() {
  return <MarketingShell>
    <PageHero eyebrow="FOR WAREHOUSE PROVIDERS" title="Put your available space in front of the right businesses." description="Create a structured warehouse profile, present your capabilities and manage qualified requests through one supplier workspace." image="yard.jpg" />
    <section className="content-section partner-benefits"><div><span className="kicker">A PROFESSIONAL LISTING</span><h2>Show the detail that buyers need.</h2><p>Bring dimensions, capacity, rates, services, images and supporting documents into a consistent listing with an explicit approval status.</p></div><ul className="check-list"><li><Check size={18} /> Warehouse profile and facility details</li><li><Check size={18} /> Capacity and availability information</li><li><Check size={18} /> Rate basis and service tariffs</li><li><Check size={18} /> Media, licences and certificates</li><li><Check size={18} /> Quotation and booking request visibility</li></ul></section>
    <section className="content-section journey compact">{steps.map(([number, title, description]) => <article key={number}><span>{number}</span><div><h3>{title}</h3><p>{description}</p></div></article>)}</section>
    <section className="cta-band"><div><h2>Ready to list warehouse space?</h2><p>Use the same secure entry point, then choose warehouse provider if your contact is new.</p></div><Link className="button primary" href="/login">Continue</Link></section>
  </MarketingShell>;
}
