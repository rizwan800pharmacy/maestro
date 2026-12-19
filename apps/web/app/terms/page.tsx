'use client';
import MaestroInfo from '../components/MaestroInfo';
import {useWebsiteLanguage} from '../components/WebsiteLanguage';
export default function Terms(){const {t}=useWebsiteLanguage();return <MaestroInfo title="Rental terms" eyebrow="TERMS"><p>{t('Rental terms are being prepared. Please contact Maestro for the applicable booking, cancellation and refund conditions.')}</p><a className="m-btn m-contact-action" href="/contact">{t('Contact our team')} ↗</a></MaestroInfo>}
