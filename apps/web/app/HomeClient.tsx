"use client";
import {vehiclePath} from "./lib/vehicleUrl";
import { useEffect, useRef, useState } from "react";
import { useRouter } from "next/navigation";
import Link from "next/link";
import { MaestroIntro } from "./components/MaestroIntro";
import MaestroWhatsAppLink from "./components/MaestroWhatsAppLink";
import VehicleRecommendations, { rememberVehicle } from "./components/VehicleRecommendations";
import SocialProfiles from "./components/SocialProfiles";
import AppDownloadLinks from "./components/AppDownloadLinks";
import CustomerAccount from "./components/CustomerAccount";
import MaestroMainNav from "./components/MaestroMainNav";
import CinematicHome from "./components/CinematicHome";
import { useRentalLocations } from "./components/useRentalLocations";
import { useWebsiteLanguage, WebsiteLanguageSwitch } from "./components/WebsiteLanguage";
import {
  ArrowUpRight,
  ArrowRight,
  MapPin,
  CalendarDays,
  ChevronDown,
  Search,
  Users,
  Briefcase,
  Gauge,
  ShieldCheck,
  Headphones,
  CarFront,
  Check,
  X,
  Menu,
  Phone,
  MessageCircle,
  Sparkles,
  KeyRound,
  ChevronRight,
} from "lucide-react";
import "./maestro.css";
export type Vehicle = {
  id: string;
  public_id: string;
  reference: string;
  name: string;
  brand: string;
  year: number;
  category: string;
  branch: string;
  color: string;
  seats: number;
  bags: number;
  transmission: string;
  fuel: string;
  daily_rate: string;
  weekly_rate: string;
  monthly_rate: string;
  deposit: string;
  daily_km: number;
  image_url: string;
  image_gallery?: string[] | null;
  video_url?: string | null;
  description: string;
  features: string[];
  unavailableForDates?: boolean;
  quote?: {
    days: number;
    total_amount: number;
    subtotal: number;
    tax_amount: number;
    deposit: number;
  };
};
const money = (n: string | number) =>
  Number(n).toLocaleString("en-AE", { maximumFractionDigits: 2 });
type HomeSections = Record<"hero" | "search" | "brands" | "fleet" | "collections" | "experience" | "process" | "monthly" | "locations" | "reviews" | "faq", boolean>;
const defaultSections: HomeSections = { hero: true, search: true, brands: true, fleet: true, collections: true, experience: true, process: true, monthly: true, locations: true, reviews: true, faq: true };
const dateOffset = (n: number) => {
  const d = new Date();
  d.setDate(d.getDate() + n);
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`;
};
export default function MaestroHome() {
  const {language,t}=useWebsiteLanguage();
  const rentalLocations=useRentalLocations();
  const router = useRouter();
  const [sections, setSections] = useState<HomeSections>(defaultSections);
  const [design,setDesign]=useState<'classic'|'cinematic'>('cinematic');
  useEffect(()=>{const preview=new URLSearchParams(window.location.search).get('design');if(preview==='classic'||preview==='cinematic'){setDesign(preview);return}fetch('/backend/api/v1/public/homepage-design',{cache:'no-store'}).then(r=>r.ok?r.json():null).then(p=>{if(p?.data?.design==='cinematic'||p?.data?.design==='classic')setDesign(p.data.design)}).catch(()=>{})},[]);
  useEffect(() => { fetch("/backend/api/v1/public/homepage-sections").then(r => r.ok ? r.json() : null).then(p => { if (p?.data) setSections({ ...defaultSections, ...p.data }); }).catch(() => {}); }, []);
  const [cars, setCars] = useState<Vehicle[]>([]),
    [branch, setBranch] = useState(""),
    [category, setCategory] = useState(""),
    [from, setFrom] = useState(dateOffset(1)),
    [until, setUntil] = useState(dateOffset(2)),
    [period, setPeriod] = useState<"daily" | "weekly" | "monthly">("daily"),
    [loading, setLoading] = useState(true),
    [error, setError] = useState(""),
    [menu, setMenu] = useState(false),
    [success, setSuccess] = useState("");
  const requestId = useRef(0);
  async function load() {
    const id = ++requestId.current;
    setLoading(true);
    setError("");
    try {
      const q = new URLSearchParams({
        branch,
        category,
        pickup_date: from,
        return_date: until,
        rate_period: period,
      });
      const r = await fetch(`/backend/api/v1/rental/vehicles?${q}`);
      const p = await r.json();
      if (!r.ok) throw Error(p.message || "Please check your rental dates.");
      let vehicles: Vehicle[] = p.data;
      // Show the full matching fleet. Cars with a conflicting booking stay
      // visible after the available cars, clearly marked and not bookable.
      {
        const browse = new URLSearchParams({ branch, category });
        const extraResponse = await fetch(`/backend/api/v1/rental/vehicles?${browse}`);
        const extra = await extraResponse.json();
        if (!extraResponse.ok) throw Error(extra.message || "Fleet unavailable");
        const availableIds = new Set(vehicles.map((vehicle) => vehicle.id));
        const additional = (extra.data as Vehicle[]).filter((vehicle) => !availableIds.has(vehicle.id)).map((vehicle) => ({ ...vehicle, unavailableForDates: true }));
        vehicles = [...vehicles, ...additional];
      }
      if (id === requestId.current) setCars(vehicles);
    } catch (e) {
      if (id === requestId.current) {
        setError(e instanceof Error ? e.message : "Fleet unavailable");
        setCars([]);
      }
    } finally {
      if (id === requestId.current) setLoading(false);
    }
  }
  useEffect(() => {
    const p = new URLSearchParams(location.search);
    if (['Economy','Sedan','SUV','Luxury','Sports','Pickup'].includes(p.get('category')||'')) setCategory(p.get('category')!);
    if (p.get("pickup_date")) setFrom(p.get("pickup_date")!);
    if (p.get("return_date")) setUntil(p.get("return_date")!);
  }, []);
  useEffect(() => {
    const query = new URLSearchParams(location.search);
    const id = query.get('vehicle');
    if (id && /^[0-9A-HJKMNP-TV-Z]{26}$/.test(id)) {
      query.delete('vehicle');
      router.replace(`/vehicles/${encodeURIComponent(id)}${query.size ? `?${query}` : ''}`);
    }
  }, [router]);
  useEffect(() => { void load(); }, [branch, category, from, until, period]);
  function openVehicle(car: Vehicle) {
    rememberVehicle(car);
    const query = new URLSearchParams({ pickup_date: from, return_date: until });
    router.push(`${vehiclePath(car.name,car.id)}?${query}`);
  }
  if(design === "cinematic") return <CinematicHome sections={sections} cars={cars} loading={loading} error={error} from={from} until={until} setFrom={setFrom} setUntil={setUntil} openVehicle={openVehicle}/>;
  return (
    <div className={`maestro-site m-home-${design}`} lang={language} dir={language === "ar" ? "rtl" : "ltr"}>
      <MaestroIntro />
      <div className="m-top">
        <span>
          <MapPin size={12} /> {language === 'ar' ? 'دبي وأبوظبي، الإمارات' : 'Dubai & Abu Dhabi, UAE'}
        </span>
        <span>
          Daily. Weekly. Monthly. <i /> Your journey, your way.
        </span>
        <a href="tel:+97142666277" dir="ltr">
          <Phone size={12} /> +971 4 266 6277
        </a>
      </div>
      <header className="m-nav">
        <Link href="/" aria-label="Maestro home">
          <img src="/assets/maestro/logo.png" alt="Maestro Rent a Car" />
        </Link>
        <MaestroMainNav open={menu} onNavigate={() => setMenu(false)} />
        <div>
          <WebsiteLanguageSwitch />
          <CustomerAccount />
          <a href="#fleet" className="m-btn small">
            {t('Find your car')} <ArrowUpRight size={16} />
          </a>
          <button
            className="m-mobile"
            aria-label={language === "ar" ? "القائمة" : "Menu"}
            aria-expanded={menu}
            onClick={() => setMenu(!menu)}
          >
            <Menu />
          </button>
        </div>
      </header>
      <main>
        {sections.hero && (
          <section className="m-hero">
          <div className="m-hero-image m-hero-slide-one" aria-hidden="true" />
          <div className="m-hero-image m-hero-slide-two" aria-hidden="true" />
          <div className="m-hero-image m-hero-slide-three" aria-hidden="true" />
          <video className="m-hero-video" autoPlay muted loop playsInline preload="metadata" aria-hidden="true" tabIndex={-1}>
            <source src="/assets/maestro/dubai-drive.mp4" type="video/mp4" />
          </video>
          <div className="m-hero-overlay" />
          <div className="m-hero-content">
            <p className="m-eyebrow">
              <span /> {t('YOUR JOURNEY, BEAUTIFULLY DRIVEN')}
            </p>
            <h1>
              {t('The keys to your')}
              <br />
              {t('next')} <em>{t('adventure.')}</em>
            </h1>
            <p>
              {t('The right car for every kind of journey.')}
              <br />
              {t('Discover the UAE, your way.')}
            </p>
            <div className="m-hero-actions">
              <a href="#fleet" className="m-btn">
                {t('Explore the fleet')} <ArrowUpRight size={19} />
              </a>
              <a href="#how-it-works" className="m-outline">
                {t('A simpler way to rent')} <ArrowRight size={17} />
              </a>
            </div>
            <div className="m-hero-trust">
              <ShieldCheck size={18} />
              <span>{t('Transparent pricing')}</span>
              <span className="m-dot" />
              <span>{t('Flexible rentals')}</span>
              <span className="m-dot" />
              <span>{t('Personal service')}</span>
            </div>
          </div>
          <div className="m-hero-caption">
            <span>{t('DISCOVER MAESTRO')}</span>
            <strong>{t('Where will the road take you?')}</strong>
            <span>{t('City escapes. Coastal drives. Every day in between.')}</span>
            <a href="#fleet" onClick={() => setCategory("")}>
              {t('Discover the fleet')} <ArrowUpRight size={15} />
            </a>
          </div>
          <div className="m-slide-index" aria-hidden="true"><b>THE FLEET</b><span /><small>MAESTRO</small></div>
        </section>
        )}
        {sections.search && (
          <section className="m-search-wrap" aria-label="Find an available car">
          <form
            className="m-search"
            onSubmit={(e) => {
              e.preventDefault();
              void load();
              document
                .getElementById("fleet")
                ?.scrollIntoView({ behavior: "smooth" });
            }}
          >
            <div className="m-search-intro"><span>{t('01 / YOUR JOURNEY')}</span><strong>{t('Find your')}{' '}<br/>{t('perfect drive.')}</strong><small>{t('Choose your trip details')}</small></div>
            <label>
              <span>
                <MapPin size={14} /> {t('PICK-UP LOCATION')}
              </span>
              <select
                value={branch}
                onChange={(e) => setBranch(e.target.value)}
              >
                <option value="">{t('All locations')}</option>
                {rentalLocations.map(location=><option key={location.public_id} value={location.name}>{language==='ar'?(location.name_ar||location.name):location.name}</option>)}
              </select>
            </label>
            <label>
              <span>
                <CarFront size={14} /> {t('YOUR STYLE')}
              </span>
              <select
                value={category}
                onChange={(e) => setCategory(e.target.value)}
              >
                <option value="">{t('All car types')}</option>
                {["Economy", "Sedan", "SUV", "Luxury", "Sports", "Pickup"].map((c) => (
                  <option key={c} value={c}>{t(c)}</option>
                ))}
              </select>
            </label>
            <label>
              <span>
                <CalendarDays size={14} /> {t('PICK-UP DATE')}
              </span>
              <input
                aria-label="Pick-up date"
                type="date"
                min={dateOffset(0)}
                value={from}
                onChange={(e) => setFrom(e.target.value)}
                required
              />
            </label>
            <label>
              <span>
                <CalendarDays size={14} /> {t('RETURN DATE')}
              </span>
              <input
                aria-label="Return date"
                type="date"
                min={from}
                value={until}
                onChange={(e) => setUntil(e.target.value)}
                required
              />
            </label>
            <button className="m-btn" type="submit">
              <Search size={17} /> {t('Find my car')}
            </button>
          </form>
        </section>
        )}
        {sections.brands && (
          <div className="m-brand-band"><div className="m-brand-heading"><span>{t('THE COLLECTION')}</span><b>{t('Find your kind of drive.')}</b></div><div className="m-brand-names" aria-label="Featured car brands">{[['BMW','bmw.svg'],['Nissan','nissan.svg'],['MG','mg.svg'],['Suzuki','suzuki.svg'],['JAC','jac.png'],['Lamborghini','lamborghini.svg']].map(([name,file])=><div className="m-brand-logo" key={name}><img src={`/assets/maestro/brands/${file}`} alt={name}/></div>)}</div></div>
        )}
        {sections.collections && (
          <section className="m-collections" aria-label="Explore vehicle collections">
            <div className="m-container">
              <div className="m-collections-heading"><div><p className="m-eyebrow">{t('DRIVE YOUR WAY')}</p><h2>{t('A car for every')} <em>{t('story.')}</em></h2></div><p>{t('From city streets to wide open roads, find the drive that feels like you.')}</p></div>
              <div className="m-collections-grid">
                {[
                  { title: 'City drives', sub: 'Easy journeys, every day', image: '/assets/maestro/mg.jpg', category: 'Economy' },
                  { title: 'Room to explore', sub: 'Space for the whole journey', image: '/assets/maestro/patrol.jpg', category: 'SUV' },
                  { title: 'Arrive in style', sub: 'Make every moment count', image: '/assets/maestro/bmw.jpg', category: 'Luxury' },
                ].map(item => <button type="button" key={t(item.title)} className="m-collection-card" onClick={() => { setCategory(item.category); if (sections.fleet) document.getElementById('fleet')?.scrollIntoView({ behavior: 'smooth' }); else window.location.href = '/cars'; }}><img src={item.image} alt="" /><span className="m-collection-shade" /><span className="m-collection-copy"><small>{t(item.sub)}</small><strong>{t(item.title)}</strong><span>{t('Explore collection')} <ArrowUpRight size={16}/></span></span></button>)}
              </div>
            </div>
          </section>
        )}
        {sections.fleet && (
          <section id="fleet" className="m-fleet m-container">
          <div className="m-section-head">
            <div>
              <p className="m-eyebrow">{t('CURATED FOR YOUR JOURNEY')}</p>
              <h2>
                {t('Find your next')} <em>{t('drive.')}</em>
              </h2>
              <p>{t('City essentials. Family favourites. Statement arrivals.')}</p>
            </div>
            <div className="m-period" aria-label="Rate period">
              {(["daily", "weekly", "monthly"] as const).map((p) => (
                <button
                  className={p === period ? "active" : ""}
                  key={p}
                  onClick={() => setPeriod(p)}
                >
                  {t(p.charAt(0).toUpperCase() + p.slice(1))}
                </button>
              ))}
            </div>
          </div>
          <div className="m-categories">
            {["", "Economy", "Sedan", "SUV", "Luxury", "Sports", "Pickup"].map((c) => (
              <button
                className={category === c ? "active" : ""}
                onClick={() => setCategory(c)}
                key={c}
              >
                <CarFront size={15} />
                {t(c || "All vehicles")}
              </button>
            ))}
            <span>
              {loading
                ? t('Checking availability…')
                : `${cars.filter((car) => !car.unavailableForDates).length} ${t('available for your dates')}${cars.some((car) => car.unavailableForDates) ? ` · ${t('additional cars shown below')}` : ''}`}
            </span>
          </div>
          {success && (
            <div className="m-success" role="status">
              <Check size={20} />
              <p>{success}</p>
              <button aria-label="Dismiss" onClick={() => setSuccess("")}>
                <X size={18} />
              </button>
            </div>
          )}
          {error && (
            <p className="m-error" role="alert">
              {error}
            </p>
          )}
          {!loading && <VehicleRecommendations cars={cars} onSelect={openVehicle} />}
          {loading ? (
            <div className="m-car-grid">
              {[1, 2, 3].map((n) => (
                <div className="m-skeleton" key={n} />
              ))}
            </div>
          ) : (
            <div className="m-car-grid">
              {cars.map((car) => (
                <article className="m-car" key={car.id}>
                  <button
                    className="m-car-photo"
                    onClick={() => {
                      openVehicle(car);
                    }}
                    aria-label={`View ${car.name}`}
                  >
                    <img src={car.image_url} alt={car.name} />
                    <span className="m-car-category">{t(car.unavailableForDates ? "Unavailable for selected dates" : car.category)}</span>
                    <span className="m-car-photo-arrow">
                      <ArrowUpRight size={21} />
                    </span>
                  </button>
                  <div className="m-car-body">
                    <p className="m-car-location">
                      <MapPin size={12} />
                      {t(car.branch)} <span>•</span> {car.year}
                    </p>
                    <h3>{car.name}</h3>
                    <div className="m-car-specs">
                      <span>
                        <Users size={15} />
                        {car.seats} {t('seats')}
                      </span>
                      <span>
                        <Gauge size={15} />
                        {t(car.transmission)}
                      </span>
                      <span>
                        <Briefcase size={15} />
                        {car.bags} {t('bags')}
                      </span>
                    </div>
                    <div className="m-car-bottom">
                      <div>
                        <small>{t('From')}</small>
                        <p>
                          {t('AED')} <strong>{money(car[`${period}_rate`])}</strong>
                          <span>
                            /
                            {t(period === "daily" ? "day" : period === "weekly" ? "week" : "month")}
                          </span>
                        </p>
                      </div>
                      <button
                        className="m-book-button"
                        onClick={() => {
                          openVehicle(car);
                        }}
                      >
                        {t("View & rent")} <ArrowUpRight size={16} />
                      </button>
                    </div>
                  </div>
                </article>
              ))}
            </div>
          )}
          {!loading && !cars.length && !error && (
            <div className="m-empty">
              <CarFront size={38} />
              <h3>{t('A different drive awaits.')}</h3>
              <p>
                {t('No cars match these dates and filters. Try another category or location.')}
              </p>
              <button
                className="m-btn"
                onClick={() => {
                  setCategory("");
                  setBranch("");
                }}
              >
                {t('Show all categories')} <ArrowRight size={17} />
              </button>
            </div>
          )}
          <p className="m-demo-note">
            {t('Demonstration fleet · Sample rates in AED, excluding 5% VAT · Refundable security deposit shown before requesting · Availability subject to confirmation')}
          </p>
        </section>
        )}
        {sections.experience && (
          <section id="experience" className="m-experience">
          <div className="m-container m-experience-grid">
            <div className="m-experience-photo">
              <img
                src="/assets/maestro/maestro-fleet-abu-dhabi.jpg"
                alt="Maestro rental vehicles in Abu Dhabi"
              />
              <span>
                <ShieldCheck size={26} />
                <b>
                  {t('Your journey.')}
                  <br />
                  {t('Our commitment.')}
                </b>
              </span>
            </div>
            <div className="m-experience-copy">
              <p className="m-eyebrow">{t('THE MAESTRO EXPERIENCE')}</p>
              <h2>
                {t('More than a car.')}
                <br />{t('A better way to')} <em>{t('go.')}</em>
              </h2>
              <p>
                {t('Whether you’re here for a weekend or making the UAE home, we make finding the right car feel effortless.')}
              </p>
              <div className="m-benefit">
                <ShieldCheck />
                <div>
                  <h3>{t('Clear from the start')}</h3>
                  <p>
                    {t('See your rental estimate, mileage allowance and deposit before you request.')}
                  </p>
                </div>
              </div>
              <div className="m-benefit">
                <KeyRound />
                <div>
                  <h3>{t('A rental that fits your life')}</h3>
                  <p>
                    {t('Choose daily, weekly or monthly plans, from compact city cars to luxury SUVs.')}
                  </p>
                </div>
              </div>
              <div className="m-benefit">
                <Headphones />
                <div>
                  <h3>{t('Real people, ready to help')}</h3>
                  <p>
                    {t('Talk to our team about your car, delivery options and rental requirements.')}
                  </p>
                </div>
              </div>
              <a href="#locations" className="m-text-link">
                {t('Meet us in Dubai & Abu Dhabi')} <ArrowUpRight size={18} />
              </a>
            </div>
          </div>
        </section>
        )}
        {sections.process && (
          <section id="how-it-works" className="m-process m-container">
          <p className="m-eyebrow">{t('LESS PLANNING. MORE EXPLORING.')}</p>
          <h2>
            {t('Your keys in')} <em>{t('three steps.')}</em>
          </h2>
          <div>
            {[
              {
                n: "01",
                icon: CarFront,
                title: "Find your match",
                text: "Explore the fleet and choose the car that fits your plans, your style and your budget.",
              },
              {
                n: "02",
                icon: CalendarDays,
                title: "Make it yours",
                text: "Select your dates and send a request. Our team will confirm your documents and rental details.",
              },
              {
                n: "03",
                icon: KeyRound,
                title: "Take the scenic route",
                text: "Collect from your chosen branch or ask about delivery. Your next chapter starts here.",
              },
            ].map(({ n, icon: Icon, title, text }) => (
              <article key={n}>
                <span className="m-step-number">{n}</span>
                <Icon size={29} />
                <h3>{t(title)}</h3>
                <p>{t(text)}</p>
              </article>
            ))}
          </div>
        </section>
        )}
        {sections.monthly && (
          <section className="m-monthly">
          <div className="m-container">
            <div>
              <p className="m-eyebrow">{t('STAY A LITTLE LONGER')}</p>
              <h2>
                {t('More freedom.')}
                <br />
                {t('One monthly')} <em>{t('plan.')}</em>
              </h2>
              <p>
                {t('Settle into your routine with flexible monthly rentals.')}
                <br />
                {t('The right car, for as long as you need it.')}
              </p>
              <button
                className="m-btn"
                onClick={() => {
                  setPeriod("monthly");
                  document
                    .getElementById("fleet")
                    ?.scrollIntoView({ behavior: "smooth" });
                }}
              >
                {t('Explore monthly rentals')} <ArrowUpRight size={18} />
              </button>
            </div>
            <img
              src="/assets/maestro/maestro-mg-sedan.jpg"
              alt="Maestro rental car in Dubai"
            />
          </div>
        </section>
        )}
        {sections.locations && (
          <section id="locations" className="m-locations m-container">
          <div>
            <p className="m-eyebrow">{t('CLOSE TO YOUR NEXT ADVENTURE')}</p>
            <h2>
              {t('Two cities.')}
              <br />
              {t('One')} <em>{t('Maestro.')}</em>
            </h2>
            <p>{t('Start your journey from our Dubai or Abu Dhabi branch.')}</p>
          </div>
          <article>
            <span>{t('01 / DUBAI')}</span>
            <h3>{t('Oud Metha')}</h3>
            <p>
              {language === 'ar' ? 'مبنى لامسي ريزيدنس' : 'Lamcy Residence Building'}
              <br />
              {language === 'ar' ? 'المحل ١١، عود ميثاء، دبي' : 'Shop No. 11, Oud Metha, Dubai'}
            </p>
            <a href="tel:+97142666277" dir="ltr">
              +971 4 266 6277 <ArrowUpRight size={17} />
            </a>
            <button
              onClick={() => {
                setBranch("Dubai");
                document
                  .getElementById("fleet")
                  ?.scrollIntoView({ behavior: "smooth" });
              }}
            >
              {t('Explore Dubai fleet')} <ArrowRight size={15} />
            </button>
          </article>
          <article>
            <span>{t('02 / ABU DHABI')}</span>
            <h3>{t('Al Salam Street')}</h3>
            <p>
              {language === 'ar' ? 'شارع السلام' : 'Al Salam St'}
              <br />
              {language === 'ar' ? 'أبوظبي، الإمارات العربية المتحدة' : 'Abu Dhabi, United Arab Emirates'}
            </p>
            <a href="tel:+97126446831" dir="ltr">
              +971 2 644 6831 <ArrowUpRight size={17} />
            </a>
            <button
              onClick={() => {
                setBranch("Abu Dhabi");
                document
                  .getElementById("fleet")
                  ?.scrollIntoView({ behavior: "smooth" });
              }}
            >
              {t('Explore Abu Dhabi fleet')} <ArrowRight size={15} />
            </button>
          </article>
        </section>
        )}
        {sections.reviews && (
          <section className="m-reviews"><div className="m-container m-reviews-inner"><div><p className="m-eyebrow">{t('THE MAESTRO EXPERIENCE')}</p><h2>{t('Every journey has a')} <em>{t('story.')}</em></h2><p>{t('Discover what customers say about their experience with Maestro Rent a Car.')}</p><a className="m-btn" href="https://maps.app.goo.gl/6QptfcyNAJs7ndb17" target="_blank" rel="noopener noreferrer">{t('View our Google reviews')} <ArrowUpRight size={17}/></a></div><div className="m-review-feature"><span className="m-review-g">G</span><p>{t('REAL EXPERIENCES')}</p><strong>{t('See our customer feedback on Google')}</strong><small>{t('Reviews and ratings are displayed directly on Google.')}</small></div></div></section>
        )}
        {sections.faq && (
          <section className="m-faq m-container">
          <div>
            <p className="m-eyebrow">{t('GOOD TO KNOW')}</p>
            <h2>
              {t('A few things')}
              <br />
              {t('before you')} <em>{t('go.')}</em>
            </h2>
          </div>
          <div>
            {[
              [
                "How do I request a car?",
                "Choose your dates and vehicle, then complete the request form. Our team will confirm availability, required documents and final rental terms.",
              ],
              [
                "Can I rent for a week or a month?",
                "Yes. Switch between daily, weekly and monthly rates in the fleet section. Weekly plans are billed in seven-day blocks and monthly plans in thirty-day blocks, rounded up.",
              ],
              [
                "What documents will I need?",
                "Requirements depend on your residency and driving license. Our team will review your documents and confirm eligibility before approving a rental.",
              ],
              [
                "Is this a live booking website?",
                "This is a demonstration prepared for Maestro. Prices and customer records are samples. Requests are saved in the demo system; no payment is collected.",
              ],
            ].map(([q, a]) => (
              <details key={q}>
                <summary>
                  {t(q)}
                  <ChevronDown size={17} />
                </summary>
                <p>{t(a)}</p>
              </details>
            ))}
          </div>
        </section>
        )}
      </main>
      <footer className="m-footer">
        <div className="m-container">
          <div>
            <img src="/assets/maestro/logo.png" alt="Maestro Rent a Car" />
            <p>
              {t('Your trusted drive in Dubai & Abu Dhabi.')}
              <br />
              {t('Everyday convenience. Extraordinary experiences.')}
            </p>
          </div>
          <div>
            <h4>{t('Explore')}</h4>
            <div className="m-footer-explore">
            <a href="#fleet">{t('Our fleet')}</a>
            <a href="/offers">{language === "ar" ? "العروض" : "Offers"}</a>
            <a href="/customer-account?section=saved">{language === "ar" ? "السيارات المفضلة" : "Saved vehicles"}</a>
            <a href="/locations">{language === "ar" ? "الفروع" : "Locations"}</a>
            <a href="/gallery">{t("Gallery")}</a>
            <a href="/about">{t("About")}</a>
            <a href="/blog">{language === "ar" ? "المدونة" : "Blog"}</a>
            <a href="/faq">{language === "ar" ? "الأسئلة الشائعة" : "FAQs"}</a>
            {sections.experience && <a href="#experience">{t('Why Maestro')}</a>}
            {sections.process && <a href="#how-it-works">{t('How it works')}</a>}
            </div>
          </div>
          <div>
            <h4>{t('Get in touch')}</h4>
            <a href="tel:+97142666277">+971 4 266 6277</a>
            <a href="mailto:Info@maestrorentcar.com">Info@maestrorentcar.com</a>
            <a href="/contact">{t('Contact & branches')}</a>
            <a href="/rental-requirements">{language === "ar" ? "متطلبات الإيجار" : "Rental requirements"}</a>
            <a href="/rental-support">{language === "ar" ? "دعم الإيجار" : "Rental support"}</a>
            <SocialProfiles />
          </div>
          <div className="m-footer-app"><AppDownloadLinks ar={language === "ar"} /></div>
        </div>
        <div className="m-footer-bottom">
          <span>
            © {new Date().getFullYear()} Maestro Rent a Car
          </span>
        </div>
      </footer>
      <MaestroWhatsAppLink className="m-contact-float">
        <MessageCircle size={21} />
        <span>{t('Chat with our team')}</span>
      </MaestroWhatsAppLink>
    </div>
  );
}
