import Link from 'next/link';
import {
  ArrowRight,
  Boxes,
  Building2,
  CheckCircle2,
  MapPinned,
  PackageCheck,
  Route,
  Snowflake,
  Sparkles,
  Warehouse,
} from 'lucide-react';

const solutions = [
  { icon: Warehouse, image: 'ambient.jpg', title: 'Ambient warehousing', text: 'Flexible space for retail, e-commerce and general inventory.' },
  { icon: Snowflake, image: 'cold.jpg', title: 'Cold chain', text: 'Temperature-aware storage for food, pharma and sensitive goods.' },
  { icon: Boxes, image: 'yard.jpg', title: 'Open yards', text: 'Practical outdoor capacity for equipment and oversized materials.' },
  { icon: PackageCheck, image: 'food.jpg', title: 'Fulfilment support', text: 'Storage, handling and distribution shaped around your operation.' },
];
const partners = [
  ['image002.png', 'CSS Kingston Logistics'], ['image004.png', 'LPL'], ['image006.png', 'Super Logic Project Management'], ['image008.png', 'Jumbo Group'],
  ['image010.png', 'LOGISTI warehouse partner'], ['image012.png', 'LOGISTI logistics partner'], ['image014.png', 'LOGISTI service partner'], ['image016.png', 'LOGISTI fulfilment partner'],
];

export function HomeExpansion() {
  return (
    <div className="home-expansion">
      <section className="home-stats" aria-label="LOGISTI network highlights" data-reveal>
        <div><strong>7</strong><span>Emirates covered</span></div>
        <div><strong>4</strong><span>Storage formats</span></div>
        <div><strong>1</strong><span>Connected journey</span></div>
        <p>From first search to final handover, LOGISTI brings space, expertise and local coordination together.</p>
      </section>

      <section className="home-solutions section" data-reveal>
        <div className="section-heading">
          <div><div className="overline">BUILT AROUND YOUR OPERATION</div><h2>More than square metres.</h2></div>
          <p>Choose the environment, location and support your supply chain needs today, with room to adapt tomorrow.</p>
        </div>
        <div className="solution-grid">
          {solutions.map(({ icon: Icon, image, title, text }, index) => (
            <Link href="/services" key={title} style={{ '--delay': `${index * 80}ms` } as React.CSSProperties}>
              <div className="solution-image"><img src={`/assets/${image}`} alt=""/><span><Icon size={23}/></span></div>
              <div className="solution-content"><small>0{index + 1}</small><h3>{title}</h3><p>{text}</p><ArrowRight size={19}/></div>
            </Link>
          ))}
        </div>
      </section>

      <section className="visual-story" data-reveal>
        <div className="visual-collage">
          <img className="collage-main" src="/assets/cold.jpg" alt="Temperature-controlled warehouse aisle"/>
          <img className="collage-small" src="/assets/yard.jpg" alt="Open logistics yard"/>
          <div className="collage-note"><MapPinned size={23}/><strong>UAE-wide search</strong><span>Local options, clearly compared.</span></div>
        </div>
        <div className="visual-copy">
          <span className="overline">SPACE WITH A PURPOSE</span>
          <h2>One brief. The right operational fit.</h2>
          <p>Tell us what you store, where you need it and how your operation moves. We help turn those requirements into a focused shortlist.</p>
          <ul>
            <li><CheckCircle2 size={18}/>Capacity and facility requirements</li>
            <li><CheckCircle2 size={18}/>Location and transport access</li>
            <li><CheckCircle2 size={18}/>Flexible and longer-term options</li>
          </ul>
          <Link className="button primary" href="/?view=search">Explore warehouse space <ArrowRight size={18}/></Link>
        </div>
      </section>

      <section className="video-story section" data-reveal>
        <div className="video-copy"><span className="overline">SEE HOW LOGISTI WORKS</span><h2>Warehousing, made easier to navigate.</h2><p>A clearer way for businesses to discover space and for warehouse partners to reach the right demand.</p><Link href="/how-it-works">Explore the journey <ArrowRight size={18}/></Link></div>
        <div className="video-frame"><video controls playsInline preload="metadata" poster="/assets/video-poster.png"><source src="/assets/logisti-story.mp4" type="video/mp4"/>Your browser does not support embedded video.</video><span><Sparkles size={17}/> The LOGISTI story</span></div>
      </section>

      <section className="partners-section" aria-labelledby="partners-title" data-reveal>
        <div className="partners-heading"><span className="overline">A CONNECTED WAREHOUSING NETWORK</span><h2 id="partners-title">Meet our partners.</h2><p>Warehouse, fulfilment and logistics specialists working across the region.</p></div>
        <div className="partner-marquee"><div className="partner-track">{[...partners,...partners].map(([image,name],index)=><div className="partner-logo" key={`${image}-${index}`} aria-hidden={index>=partners.length}><img src={`/assets/partners/${image}`} alt={index<partners.length?name:''}/></div>)}</div></div>
        <Link className="text-button partners-link" href="/partner">Become a LOGISTI partner <ArrowRight size={17}/></Link>
      </section>

      <section className="route-band" data-reveal>
        <Route size={34}/><div><span className="overline">CONNECTED SERVICES</span><h2>Storage is only one part of the journey.</h2><p>Explore transport and logistics support shaped around the movement of your goods.</p></div><Link className="button secondary" href="/services/logistics">Explore logistics <ArrowRight size={18}/></Link>
      </section>

      <section className="final-home-cta section" data-reveal>
        <Building2 size={34}/><span className="overline">READY FOR THE NEXT MOVE?</span><h2>Let’s find the space that moves your business forward.</h2><div><Link className="button primary" href="/contact">Talk to our team <ArrowRight size={18}/></Link><Link className="button secondary" href="/partner">List your warehouse</Link></div>
      </section>
    </div>
  );
}
