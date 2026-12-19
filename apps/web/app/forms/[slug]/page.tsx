'use client';

import { useParams } from 'next/navigation';
import { CmsLeadForm } from '../../components/CmsLeadForm';
import { MarketingShell } from '../../components/MarketingShell';

export default function PublicMarketingFormPage() {
  const { slug } = useParams<{ slug: string }>();
  return <MarketingShell><section className="content-section"><div className="cms-public-form-wrap"><CmsLeadForm slug={slug}/></div></section></MarketingShell>;
}
