'use client';
import MaestroInfo from '../components/MaestroInfo';
import {useWebsiteLanguage} from '../components/WebsiteLanguage';
export default function Privacy(){const {t}=useWebsiteLanguage();return <MaestroInfo title="Privacy information" eyebrow="PRIVACY"><p>{t('Privacy information is being prepared. Please contact Maestro for details about how your information is handled.')}</p><a className="m-btn m-contact-action" href="/contact">{t('Contact our team')} ↗</a></MaestroInfo>}
