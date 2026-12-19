'use client';
import {useWebsiteLanguage} from '../components/WebsiteLanguage';
import Link from 'next/link';
import MaestroInfo from '../components/MaestroInfo';
export default function HowItWorks(){const {t:translate}=useWebsiteLanguage();return <MaestroInfo title="Your journey starts here." eyebrow="HOW IT WORKS"><div className="m-info-grid">{[['01','Find your drive','Explore the fleet and select your rental dates.'],['02','Send your request','Tell our team what you need and review your estimate.'],['03','Get ready to go','Our team confirms availability, documents and rental terms.']].map(([n,title,body])=><article className="m-info-card" key={n}><span>{n}</span><h3>{translate(title)}</h3><p>{translate(body)}</p></article>)}</div><p><Link className="m-btn" href="/#fleet">{translate("Explore our fleet ↗")}</Link></p></MaestroInfo>}
