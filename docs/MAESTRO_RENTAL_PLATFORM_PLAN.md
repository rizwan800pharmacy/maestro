# Maestro Rent a Car — complete platform plan

**Status:** Planning draft · 16 December 2026  
**Scope:** Maestro's separate environment and infrastructure. Preserve LOGISTI and its data.  
**Approach:** Extend the existing Maestro website, Laravel API, customer mobile app, WhatsApp panel, CRM and marketing tools, subject to an initial technical audit. The current rental implementation is a demo; existing features must be verified before being treated as production-ready.

**Detailed customer experience scope:** [Website and mobile app feature scope](MAESTRO_WEBSITE_MOBILE_SCOPE.md), including the complete page and screen list, multilingual requirements, email/mobile OTP accounts and customer self-service features.

## 1. Product goal

Provide one connected rental platform for customers, office staff, fleet teams, management and support agents. A customer can find and book a vehicle, pay through Geidea, submit documents, and request assistance. Staff can manage the vehicle and rental from reservation through return. The website, mobile app, backend and WhatsApp panel use the same availability, pricing and booking information.

Support English and Arabic, including right-to-left layouts, accessible interactions and UAE time-zone handling. Any third-party accounts, policies and production credentials remain subject to Maestro's confirmation and provider approval.

## 2. Existing foundation and boundaries

- The existing Maestro project has a public fleet website, demo rental requests, basic date-based availability, customer profiles and document storage, staff administration, a WhatsApp workspace, marketing and social integration, and a customer mobile app. Verify the live and local versions during Phase 0.
- Existing rental requests are demo records and do not constitute a verified Geidea payment or a complete rental contract. Existing logistics-oriented payments and notifications must not be assumed to work for car rentals.
- Keep Maestro isolated from LOGISTI: separate application configuration, data, deployments, payment credentials, storage and queues. Shared external Meta assets are used only as explicitly authorised; do not change LOGISTI's configuration.
- Do not copy real identity documents, customer conversations, tokens or payment data into test fixtures. Clearly label sample records.

## 3. Users and access

- **Customer:** search, book, pay, manage rentals, upload documents and request help through web, app or WhatsApp.
- **Reservations and sales agent:** manage quotes, bookings, locations, approved discounts and customer communication.
- **Branch and handover staff:** prepare vehicles, inspect, hand over, collect and process returns.
- **Fleet and maintenance team:** manage service schedules, maintenance blocks, transfers and replacement vehicles.
- **Supplier or partner rental company:** manage authorised fleet, availability, rates and fulfilment through a restricted supplier workspace, where enabled.
- **Supplier manager:** onboard partners, manage commercial agreements, review supplier allocations and approve settlements.
- **Emergency and support staff:** handle breakdown, accident, service and replacement requests.
- **Finance:** review payments, refunds, deposits, fees, invoices and reconciliation.
- **Marketing manager:** configure campaigns, pricing promotions and approval workflows.
- **Administrator:** manage offices, users, roles, settings, integrations and audit history.

Apply least-privilege access, branch restrictions where configured, approval limits and audit logging for sensitive actions. Emergency availability remains 24/7; other department hours are configurable.

## 4. Customer journeys

### 4.1 Homepage to booking

1. Search by pickup and return location, dates and times, and optionally vehicle category and driver age.
2. Carry search details into results and the booking wizard. Show vehicles available for the exact period and location. Optionally display unavailable vehicles with the next genuinely bookable date when determinable.
3. Select a vehicle, review photos, features, terms and price; choose extras and enter a promotion code.
4. Review all charges, pickup and return conditions, deposit and cancellation terms.
5. Enter customer and driver details, accept the applicable terms, and provide required documents or submit them later if the policy permits.
6. Create a temporary hold for the configured checkout window; complete Geidea payment or choose a permitted alternative.
7. Confirm the booking only according to payment, document and staff-approval rules. Send a reference and status, with a link to manage the booking.

A WhatsApp enquiry should continue to open a prefilled vehicle-specific message without requiring the booking form or adding dates the customer did not choose to share. Track an anonymous vehicle enquiry separately from a confirmed message or booking.

### 4.2 Customer account and mobile app

Customers can view and manage their profile, identity documents, quotes, bookings, payments, invoices, pickup information and active rentals. They can request an extension, cancellation, support, maintenance or replacement and follow request progress. Show whether each request is pending, approved or completed. Notify customers about material changes.

## 5. Multi-office fleet and location model

- Maintain offices with addresses, map coordinates, contact details, time zones, operating hours, holiday exceptions and services.
- Maintain delivery and collection zones, airport, hotel and customer-address services, lead times, service windows, distance or zone eligibility and fees.
- Maintain each physical vehicle, its plate and internal reference, category, home and current office, condition, mileage, service due dates, photos, features and status. Specify whether customers book a category or a specific vehicle.
- Support collection and return at the same or different offices. Track a vehicle's future location from its committed movements, not only its present branch.
- Plan and record office-to-office transfers and handover preparation/cleaning buffers. An agent can only promise a vehicle if the location and timing are feasible.
- Apply office-level access controls, reporting and override policies as configured.

### 5.1 Supplier and partner fleet

Maestro may offer vehicles owned or operated by another rental company. Model these as **supplier vehicles** in the same fleet catalogue, while retaining a clear owner, operator and fulfilment party for every vehicle and booking. Maestro controls what is published to customers.

#### Supplier onboarding and agreements

- Maintain each supplier's legal/trade information, contacts, service areas, hours, offices, verification status, documents and account manager. Support pending, active, suspended and inactive statuses with audit history.
- Record agreement dates, pickup and return responsibility, customer-facing branding, permitted channels, insurance and incident responsibilities, cancellation rules, settlement terms and contract documents. Confirm these rules with Maestro and each supplier.
- Offer a restricted supplier workspace for authorised users to manage their own vehicles, availability, booking requests and statements. Enforce tenant isolation: suppliers cannot see other partners' records or unrelated customer information.

#### Supplier vehicles, locations and availability

- Mark vehicles as Maestro-owned or supplier-provided and link supplier vehicles to the appropriate company, supplier reference, locations, approved photos and specifications. Show supplier identity to staff; customer-facing disclosure follows the agreement and approved policy.
- Support supplier offices and delivery zones, pickup and return fees, lead times and one-way restrictions. Start with staff or supplier-portal updates; consider imports and APIs after verifying each partner's capabilities. Track availability source and verification time.
- Where Maestro has exclusive, authoritative control of a supplier vehicle, use the shared allocation ledger and database constraint. A constraint prevents conflicts among allocations known to Maestro; it cannot guarantee that a partner has not sold the same vehicle elsewhere.
- Configure confirmation mode by supplier: immediately bookable only when allocation authority and availability are verified; otherwise show **pending supplier confirmation**. Set deadlines, expiry and escalation. Flag stale or conflicting partner updates, pause sales where configured, and provide staff resolution.
- Maintenance, supplier closures, blackouts, transfers and replacements must affect supplier availability and trigger conflict handling.

#### Commercial terms and settlements

- Record confidential supplier buy/net rates, customer sell rates, markups and/or commissions, tax, seasonal and duration terms, delivery fees, deposit responsibilities and permitted discounts or waivers. Support fixed and percentage arrangements according to the agreement.
- Use the shared quote engine, separating internal costs, commission and customer-visible amounts. Save the commercial agreement and price snapshot with the booking; do not expose supplier costs or margins to customers.
- Define who collects the rental fee and deposit, issues the invoice, processes Geidea refunds and bears cancellations, damage, fines, tolls, chargebacks and no-shows. Do not assume Geidea can split payments between businesses; confirm merchant capabilities and contractual setup first.
- Track supplier payables, approved adjustments, statements, settlement status, finance approval and reconciliation with a full audit history. Support reversals and disputed amounts. Provide permitted reports by supplier for bookings, revenue, costs, commission, utilisation and outstanding balances.

#### Supplier booking and fulfilment

1. Search approved owned and supplier fleet together. Show where supplier confirmation is required and display the applicable pricing and terms.
2. Create a hold or supplier request according to allocation authority; notify the correct staff and supplier without sharing unnecessary documents or payment information.
3. The supplier or authorised staff accept, decline or propose an alternative. Record confirmation, deadlines and expiry. On decline or timeout, release Maestro's hold and offer alternatives or begin the applicable refund process.
4. Record fulfilment, handover, driver, vehicle condition and return. Link accident, service or replacement cases to the responsible supplier and agreement.
5. Calculate supplier payable and Maestro commission using the agreed snapshot, apply approved adjustments, reconcile and settle.

Define late payment, supplier decline or expiry after payment, changing external availability and replacement handling. Customer-facing status must distinguish a paid/requested booking from a supplier-confirmed booking.

## 6. Shared availability, maintenance and holds

### 6.1 Single allocation ledger

Create a common allocation model for each physical vehicle and time interval. It represents temporary holds, confirmed and active rentals, maintenance, cleaning, planned transfers and other authorised operational blocks, linked to their source records. Maintenance is its own workflow, not a fake booking.

All search, quotes, booking creation, agent actions, extensions, maintenance, replacement and transfer workflows use the same allocation service. Date/time rules, time zone, pickup/return buffers and interval boundaries must be consistent. Use half-open intervals `[start, end)` so adjacent allocations are possible where buffers permit.

For PostgreSQL, enforce non-overlapping active blocking allocations using an exclusion constraint with a suitable range type and a fixed status predicate, alongside transactional locking and validation. Holds whose deadline has elapsed are explicitly transitioned to expired/released by workers and reconciled before new allocations; an exclusion constraint cannot safely use a changing `now()` predicate. Review migration, legacy data conflicts and database extension privileges before deployment.

### 6.2 Maintenance

- Record service type, reason, vehicle, planned and actual time, office/workshop, supplier, status, cost, mileage and notes.
- Schedule maintenance blocks, preventive service reminders and emergency out-of-service periods.
- Flag conflicts with existing bookings before confirming a block; support manager-approved rescheduling and replacement workflows.
- Close or extend maintenance and return the car to sale only when it is ready and at an appropriate location.
- Show next availability only when the location and all known blocking allocations permit an actual subsequent booking; otherwise show availability requires confirmation.

### 6.3 Holds and concurrency

- Allow a manager to configure the hold start point and duration. Show an expiry countdown and ensure workers release expired holds, with monitoring and recovery for missed jobs.
- Protect against concurrent booking and modification across website, app, staff and WhatsApp; verify with parallel transaction tests.
- Make requests idempotent and handle browser retries, abandoned sessions, duplicate callbacks and delayed payment results. A successful late payment after release must trigger availability recheck and an explicit exception, alternative or refund workflow; never confirm an unavailable vehicle.

## 7. Pricing and quote engine

### 7.1 Pricing inputs

Calculate on the server from the vehicle or category, pickup and return date/time, offices and delivery zones, rental duration, customer eligibility, driver age, selected add-ons, campaign or promotion, tax and deposit policy. Do not trust prices sent by a browser or app.

### 7.2 Configurable rules

- Base day/week/month rates and clearly defined billing blocks, partial-day and time-zone rules.
- Seasonal, date-range, weekday/weekend, holiday and office-specific rate lists.
- Duration tiers and discounts, corporate/customer-specific prices, coupon codes and campaign offers.
- Demand-based adjustments from defined signals such as remaining availability, occupancy or time before pickup. Provide minimum/maximum prices, rule limits, validity periods, transparent precedence and optional manager approval. Define how low-volume vehicles and unavailable data are handled.
- Extras, optional cover, additional driver, child seat, mileage packages and other add-ons; define per-day, per-rental and capped charges.
- Pickup, return, delivery, collection, airport, zone, after-hours and one-way fees.
- Young-driver surcharge and eligibility rules, only where set by Maestro.
- Automatic conditional fee waivers and authorised manual waivers with reason and audit history. Rules may use duration, booking value, branch, zone, vehicle, customer type or campaign.
- Tax, refundable deposit, currency and rounding rules configurable to Maestro's approved policy.

Define whether discounts can be combined, whether they apply before or after add-ons and fees, and how overlapping seasons/rules are resolved. Provide price preview and explainable line items. Store quote version, rule snapshot, validity/expiry, tax and deposit separately; never change a confirmed booking's historical price silently. Lock the payable amount for a defined checkout period and re-quote transparently if it expires.

## 8. Geidea payments and finance

- Integrate Geidea's UAE merchant account using a supported checkout/session flow and server-side credentials. Use its test environment before live enablement.
- Create payment records linked to the rental, with server-calculated AED amount, provider transaction IDs and idempotency keys. Never store card numbers or card security codes in Maestro.
- Verify callbacks and reconcile provider status before updating payment and booking records. Handle pending, successful, failed, cancelled, duplicate and late callbacks, retries and reconciliation.
- Support eligible full/partial rental payments, approved pay-at-pickup choices, invoices, payment links, full/partial refunds, financial reporting and audit trails as enabled by the merchant account.
- Confirm with Geidea and Maestro whether UAE pre-authorisation, capture, deposit holds, partial captures, refunds and wallet methods are available for their specific account. Do not assume card holds are supported. Configure a compliant alternative deposit process if needed.
- Ensure paid amounts, deposits, refunds, waivers, fines, tolls and outstanding balances remain separate and accurately reflected in the admin and WhatsApp customer profile.

## 9. Rental lifecycle and contracts

- Booking statuses: draft/quote, hold, awaiting payment or approval, confirmed, active, completed, cancelled and exception. Define allowed transitions and timestamps; payment and document status are separate from booking status.
- Customer and driver eligibility, verification, driving licence expiry, Emirates ID or passport, and visa where applicable. Support secure upload from admin, app and WhatsApp, document expiry reminders and restricted access.
- Contract terms, rate and policy snapshots, electronic acceptance/signatures where approved, receipts and invoices.
- Pickup inspection: driver identity, vehicle photos, condition, mileage, fuel/charge, accessories and signed handover.
- During rental: extensions, vehicle exchange, added driver, additional services, roadside support and billing changes with approval and payment policy.
- Return inspection: condition and photos, mileage, fuel/charge, damage, fines/tolls, extra time and mileage; confirm outstanding balance and deposit treatment.
- Cancellations, no-shows, late returns and disputes follow configurable policy and staff approval.

## 10. Accident, breakdown, service and replacement requests

All requests must be available from the customer app and account, staff backend and WhatsApp-assisted workflows. A request is linked to the customer, active rental, vehicle and office. Allow staff to create a case on a customer's behalf.

### 10.1 Accident and incident reports

- Create an incident with location, time, vehicle, rental, description, contact details and urgency. Allow customer-uploaded photos, videos and relevant documents, with file limits and access control.
- Show clear, configurable emergency guidance, including how to reach emergency services and Maestro's 24/7 Emergency department. Do not assume the app provides emergency dispatch or legal/insurance advice.
- Capture whether the vehicle is driveable, whether towing or a replacement is requested, and relevant police/insurance report references as supplied by the customer or staff.
- Route to Emergency or the responsible team; record assignment, follow-up, timeline, notes, attachments, supplier/insurer coordination and resolution. Restrict sensitive details.
- If the vehicle becomes unavailable, create an operational/maintenance block and flag affected future bookings. Any existing allocation conflict must be handled through an explicit exception workflow.

### 10.2 Service and roadside requests

- Allow requests for a breakdown, warning light, tyre issue, routine service or other problem, with location, symptoms, urgency and attachments.
- Assign to the responsible office/team; record acknowledgement, progress, appointment, provider, work, costs and completion.
- Block the affected vehicle if needed, respecting existing commitments. Give customer updates without promising a response time unless Maestro configures one.

### 10.3 Replacement requests

- Record reason, priority, current location, preferred time and whether delivery/collection is needed.
- Let staff search alternatives using the same availability, branch and allocation checks. Show any price or fee difference and waiver authority.
- Reserve the replacement and manage the original vehicle's return, transfer or maintenance atomically where possible. Record approval, timing, condition inspections, contract changes, payments and customer notification.
- Distinguish a replacement request from an approved replacement. Do not release or reassign a vehicle automatically without the configured approvals.

Use configurable case statuses, priorities, assignment rules, department hours and escalation. Emergency remains available around the clock. Keep the history visible in the relevant rental and customer record.

## 11. Website and app redesign

### 11.1 Design direction

Create a modern, premium and practical Maestro identity using the company's approved logo, brand colours, vehicle photography and content. Design a consistent component system for the public website, customer app and staff interfaces. Keep booking details legible and actions clear.

### 11.2 Website

- Refresh the homepage, navigation, fleet search and listing, vehicle detail, booking wizard, offers, locations, account and support pages.
- Add purposeful transitions, polished hover/rollover states, image treatments, loading skeletons and subtle entrance animations. Use optimised images and responsive layouts for phone, tablet and desktop.
- Make vehicle cards easy to compare; show transparent availability and price breakdowns, including location charges and discounts.
- Provide a compact WhatsApp action, forms that explain their purpose, a clear booking progress indicator and useful validation/error states.
- Provide keyboard access, visible focus states, suitable contrast, reduced-motion support, graceful image fallbacks and fast loading. Avoid blocking users with long intros.

### 11.3 Customer mobile app

- Upgrade the existing customer mobile app, verify which app directory and release target are active during Phase 0, and retain the connected Maestro backend.
- Build a clear home, search, offers/new arrivals, bookings and account/support navigation. Respect device safe areas and bottom system navigation.
- Add restrained launch animation, screen transitions, interactive feedback, loading/empty/error states and vehicle galleries. Preserve performance and reduced-motion settings.
- Provide booking, payment handoff or supported Geidea mobile SDK, documents, booking status, notifications, accident/service/replacement requests and WhatsApp contact.
- Support English/Arabic and RTL, accessible touch targets, device rotation and screen sizes as appropriate. Test on the user's attached phone and at least one additional device profile before release.

### 11.4 Staff and WhatsApp panel

- Provide a coherent Maestro-themed dashboard with accessible, bilingual labels and layouts; preserve existing authorised workflows.
- Add vehicle search, booking and price details, calendar, customer documents, outstanding balances, request/case history and payment-link initiation according to role permissions.
- Ensure uploaded and received media remains visible and protected. Agent routing, departments and hours remain configurable; monitor background workers and failures.

## 12. CRM, marketing and communications

- Preserve campaign attribution from search/enquiry through booking where technically available. Keep anonymous WhatsApp clicks distinct from confirmed messages, customer leads and completed bookings.
- Maintain marketing campaigns, regional/language variants, templates, social connections, scheduling, content review and manager approval before publishing. Confirm platform-specific restrictions and credentials before live publishing.
- Allow targeted promotions and coupon codes to link to pricing rules with eligibility and expiry.
- Provide configurable customer and staff notifications by email, in-app/push and WhatsApp where enabled. Maintain consent, delivery status, retries, templates and audit history. Check WhatsApp messaging windows and approved template requirements.

## 13. Security, privacy and reliability

- Enforce per-role and per-branch permissions on the server, not just in the interface. Protect documents and incident attachments behind authorised access; avoid public permanent URLs for identity documents.
- Use encrypted transport, managed secrets, signed/verified webhooks according to each provider, appropriate logging redaction, backups and tested restoration.
- Record a complete audit trail for pricing changes, discounts/waivers, booking status changes, vehicle allocations, payment/refund actions, document access and case assignments.
- Define retention and deletion policies with Maestro, including customer documents, accident media and financial records. Obtain review of applicable local requirements rather than assume a legal policy.
- Monitor queues, payment callbacks, missed hold expiry, failed notifications, storage, job retries and API health. Reconcile vehicle allocations and payment records.
- Keep production activation, social publishing and live payment operations under Maestro's existing authorisation process. Use test accounts and clearly marked records during development.

## 14. Phased delivery and acceptance

Phases are ordered by dependency; design and preparation may overlap. Timing and cost require an audit and agreed scope, so no estimates are assumed here.

### Phase 0 — Discovery and technical audit

**Deliverables:** inventory current Maestro code, live services, databases and mobile app; identify reusable CRM/WhatsApp/marketing pieces and demo-only features; review open-source alternatives and licensing if beneficial; define migration and rollback; collect branch, fleet, rate, fee, rental and deposit policies; confirm Geidea test access and merchant features; agree design direction.

**Acceptance:** approved feature matrix, decisions, architecture, data migration plan and prioritised release scope. LOGISTI isolation confirmed.

### Phase 1 — UX, design system and prototypes

**Deliverables:** website and mobile journeys, wireframes and approved responsive designs for search, booking, account and help; reusable bilingual design system; motion and accessibility guidance; staff workflow prototypes.

**Acceptance:** reviewed desktop/mobile layouts, English/Arabic and RTL examples, reduced-motion behaviour, and a clickable booking and support prototype.

### Phase 2 — Offices, fleet and availability foundation

**Deliverables:** offices/zones, vehicle locations, allocation ledger, database exclusion constraint, maintenance blocks, cleaning buffers, transfers, availability service and fleet calendar; migrate demo data without treating it as real.

**Acceptance:** every channel uses the same availability, maintenance blocks exclude a car, one-way location is respected, and simultaneous requests cannot create overlapping active allocations. Test adjacent periods, time zones, transfers, expiry and maintenance conflicts.

### Phase 3 — Quotes, pricing and offers

**Deliverables:** seasonal and branch rates, demand rules, duration tiers, add-ons, driver surcharge, location fees, promotions, waivers, taxes, quote expiry, staff permissions and clear breakdowns.

**Acceptance:** approved example scenarios calculate consistently across website, app and staff panel; rule precedence, caps, rounding, date boundaries and historical price snapshots pass tests.

### Phase 4 — Booking, holds and customer accounts

**Deliverables:** homepage date/location search, available/unavailable results, booking wizard, customer and driver details, customer account, documents, booking state machine, temporary holds and release worker.

**Acceptance:** customer can complete a test booking with correct quote and documents; holds expire and release; retries and concurrent bookings are safe; no payment is falsely marked complete.

### Phase 5 — Geidea and notifications

**Deliverables:** Geidea sandbox checkout, verified callback and reconciliation, configured payment options, eligible refunds, payment links where supported, email/WhatsApp/in-app notifications and monitoring.

**Acceptance:** test successful, declined, pending, duplicate, cancelled and late payments; booking and payment states remain consistent; no real card data is stored; deposit behaviour is approved for the merchant account.

### Phase 6 — Operational rental lifecycle

**Deliverables:** staff booking management, contract terms, verification, handover and return inspections, extensions, deposits, extra charges, invoices, returns and reporting.

**Acceptance:** staff complete a rental from confirmation through return, with auditable charges, inspections, roles and document access.

### Phase 7 — Accident, service and replacement workflows

**Deliverables:** customer and staff case submission, secure attachments, emergency routing, assignment, status updates, service/maintenance connection, replacement availability and handover.

**Acceptance:** simulate an accident, a breakdown and a replacement end to end; affected fleet availability and bookings are handled correctly; Emergency routing and permissions work; customer receives configured updates.

### Phase 8 — Mobile app, WhatsApp and marketing integration

**Deliverables:** modern English/Arabic customer app with approved navigation and animations; booking and Geidea handoff; support cases; WhatsApp agent views, vehicle search and quote sharing; CRM and campaign attribution; preserved social approval flow.

**Acceptance:** key customer and staff journeys use the same backend and are tested on the attached phone and representative devices; safe areas, RTL, reduced motion, media previews and permissions work.

### Phase 8A — Supplier and partner fleet

**Dependencies:** shared availability, pricing, booking and operational workflows in Phases 2–6. Supplier discovery and contract design can start during Phase 0; implement before or alongside Phase 8 according to Maestro's launch priorities.

**Deliverables:** supplier onboarding and agreements, role-restricted partner workspace, supplier vehicles and locations, source-aware availability, supplier confirmation and expiry, internal net rates and commissions, booking/incident ownership, payables, statements and reconciliation. Add imports or APIs only where a partner supports them and integration is agreed.

**Acceptance:** test an authoritative supplier vehicle with concurrent Maestro bookings, and separately test non-authoritative external inventory that requires supplier confirmation. Verify supplier isolation, stale inventory handling, decline/timeout after payment, replacement cases, commission snapshots, adjustments and settlement reports. Demonstrate that no supplier or customer sees another supplier's private rates or information.

### Phase 9 — Pilot and production launch

**Deliverables:** end-to-end regression, accessibility and performance checks; concurrency and recovery tests; security review; backups and restore drill; staff training; production configuration and rollback plan.

**Acceptance:** Maestro signs off agreed scenarios, payment and deposit policies, operational workflows and pilot results. Enable live payment credentials and production operations only after the required business and provider approvals.

## 15. Testing and operational readiness

- Automated pricing examples covering seasonal overlaps, availability thresholds, tier boundaries, coupon stacking, fees, waivers, driver surcharge, VAT and rounding.
- Concurrent allocation and booking tests with real PostgreSQL constraints; maintenance, transfer, extension, hold-expiry and late-payment edge cases.
- Geidea sandbox tests for callback authentication, duplicate/reordered events, amount/currency mismatch, failure, refunds and reconciliation. Confirm any account-specific features with Geidea.
- Incident and replacement simulations including attachments, emergency routing, permissions and the effect on future bookings.
- Supplier confirmation and stale external availability, concurrent internal allocations, partner isolation, commissions, declined bookings after payment, settlement reversals and reconciliation.
- English/Arabic, RTL, keyboard/screen-reader, reduced-motion, slow network, mobile safe-area and browser/device checks.
- Deployment and rollback rehearsal, backups and restoration, queue health checks, security/access review and documented support procedures.

## 16. Decisions and information required from Maestro

1. Offices, delivery zones, office hours, airport/hotel service areas and one-way routes.
2. Fleet data and whether bookings guarantee a specific vehicle or a category.
3. Base, seasonal and demand pricing; discount tiers, coupon stacking, fee and waiver rules; tax and rounding policy.
4. Pickup and return lead times, transfer buffers, cancellation, no-show, extension, damage and deposit policies.
5. Document requirements by customer and driver type, verification process and retention rules.
6. Geidea test account and confirmed UAE merchant capabilities; allowed payment methods and who approves live activation. Credentials should be provided through a secure channel, not pasted into the plan.
7. Instant confirmation versus staff approval, hold duration and handling of payment after expiry.
8. Accident and roadside procedures, emergency escalation contacts, service partners and replacement eligibility.
9. Staff roles, office access, waiver limits, notification channels and marketing approval responsibilities.
10. Approved brand assets, vehicle images, bilingual copy, design preferences, mobile platforms and release requirements.
11. Supplier agreements and contact details; fleet ownership and booking authority; confirmation deadlines; partner rates and commissions; who collects payments, deposits and refunds; fulfilment, liability and settlement terms; and partner availability integration options.
