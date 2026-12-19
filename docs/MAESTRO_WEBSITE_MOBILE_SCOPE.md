# Maestro Rent a Car — website and mobile app feature scope

**Status:** Planning draft · 16 December 2026  
**Related:** [Complete rental platform plan](MAESTRO_RENTAL_PLATFORM_PLAN.md)  
**Products:** Public website, customer account and customer mobile app, connected to Maestro's unified rental backend and WhatsApp support.

This document is a proposed feature and screen list, not a claim that all features are currently implemented. Maestro's real business rules, payment capabilities, content and launch priorities must be confirmed during discovery. Keep Maestro's data and deployments separate from LOGISTI.

## 1. Product objectives

Customers should be able to find a car, understand availability and the full price, make a booking, pay through Geidea where enabled, upload required documents and manage the rental. They should also be able to save vehicles, send enquiries, contact the team, and report an accident, breakdown or replacement need.

The website and customer app should use the same source of truth for fleet, locations, availability, pricing, customer accounts, bookings, documents, payments, support requests, favourites and notifications. Staff use the shared backend and authorised WhatsApp panel. A change on one channel should appear on the others once saved, subject to normal synchronisation delays.

## 2. Languages and accessibility

- Launch with **English and Arabic**, with a language switch on the website and in the app. Structure translations so further languages can be added without rebuilding each feature.
- Translate navigation, forms, validation, booking/payment/support status, notifications, transactional messages, terms, and system errors. Maintain translated vehicle descriptions, offers, FAQs, policies and SEO content in the CMS, with a defined fallback for missing translations.
- Arabic screens and components use right-to-left layout, while phone numbers, booking references, dates, currencies, email addresses and other mixed-direction text remain readable. Use appropriate locale formatting; the booking always stores an unambiguous time zone and amount.
- Remember the chosen language where feasible, including before login; synchronise a signed-in user's preference across devices. Staff can see the customer's preferred language. Do not infer a legal nationality, branch, or currency solely from language.
- Design responsive layouts, good contrast, visible focus, screen-reader labels, keyboard navigation and meaningful errors. Support reduced motion, accessible touch targets, dynamic text and sensible loading/empty states. Test on real phones and representative browsers.

## 3. Identity, login and account security

### 3.1 Authentication methods

- Let customers choose **email + one-time code** or **mobile number + one-time code** for registration and login. Use verified email delivery and an approved SMS/other OTP provider; select providers based on UAE and international delivery, cost and reliability. WhatsApp login codes require separate provider/product approval and must not be assumed to be enabled.
- Send a time-limited, single-use code. Provide resend cooldown, limited attempts, rate limits, abuse protection, expiration, delivery-error handling and recovery paths. Codes should not appear in logs; store only protected verification data.
- Normalise phone numbers in international format; support country selection and validation. Make delivery costs and any consent requirements explicit where applicable.
- Login/signup screens: choose email or mobile, enter contact, enter code, resend/change contact, expired/invalid code, access restored and first-time profile setup. Return the customer to their previous search or booking after successful login where possible.
- Allow customers to add and verify both email and mobile. **Never merge accounts automatically merely because an unverified contact matches**; link or change contacts only after appropriate verification and an explicit recovery process. Define duplicate existing profile and lost-number recovery procedures with Maestro.
- Decide with Maestro whether customers can browse and enquire as guests, and whether a verified account is required before paying, confirming or managing a booking. Default planning assumption: browsing and vehicle enquiries do not require login; booking confirmation requires a verified contact.
- Support secure sessions, logout, session expiry, device/session revocation where offered, backend authorisation, account suspension, privacy controls and audited staff access. Do not rely on OTP alone as permission to access another customer's booking or documents.

### 3.2 Account profile

- Name, verified email and mobile, country/nationality where needed, customer type (resident, tourist or corporate), preferred language and optional communication preferences.
- Driver information and additional drivers, subject to eligibility and Maestro's approved privacy policy.
- Editable contacts with re-verification; customer-facing account and data/deletion request options consistent with agreed retention and legal requirements.
- Display document verification and expiry status without implying approval before staff review.

## 4. Public website: full page and section list

### 4.1 Homepage

- Brand header with logo, main navigation, language selector, account and clear booking/contact actions.
- Modern hero using approved vehicle imagery or a lightweight accessible video, with a concise value statement.
- Prominent search: pickup and return locations, dates/times, optional category and driver age. Clearly show if pickup and return differ.
- Featured fleet with at least the agreed number of available cars, images, category, branch/location, starting rate and vehicle detail action; do not portray unavailable vehicles as available.
- Category shortcuts, new arrivals, current offers, long-term rentals and popular destinations/branches.
- How booking works, delivery and collection options, why choose Maestro, reviews where verified and approved, FAQ previews and contact/WhatsApp actions.
- Footer: contact, branch hours, about, policies, accessibility, social links, app links and language selection.
- Each call to action goes to a functioning destination; data and prices come from the backend, not hard-coded demo placeholders.

### 4.2 Fleet search and results

- Location/date/time search, with previous selection carried over from homepage and editable search summary.
- Filters: vehicle category, brand/model, branch or delivery zone, price range, seats, transmission, fuel/EV, luggage, features and promotional eligibility where supported. Sort by relevance, price, newest or other approved options.
- Card image, name/category, key specifications, price basis and availability. Mark supplier-confirmation-required vehicles accurately. Show unavailable vehicles and a next available date only when the backend can determine a genuinely bookable period and location.
- Save/unsave a vehicle; sign-in prompt or guest-local list according to agreed policy. Result loading, no matches, API failure and accessible pagination or load-more states.
- Search parameters can be linked/shared without exposing private customer information; preserve campaign attribution where allowed.

### 4.3 Vehicle details

- Image gallery with zoom, responsive thumbnails, specifications, description, inclusions, mileage, rental requirements, office/delivery options, terms and cancellation information.
- Availability calendar and relevant price or date-based estimate, with a clear breakdown and conditions. Explain when a supplier must confirm.
- Book/request, save, share and compact WhatsApp enquiry actions. The vehicle-specific WhatsApp message opens without requiring the booking form and does not automatically include dates unless the customer chooses them.
- Display related vehicles, offers and branch information when available. Links from social campaigns resolve to the correct vehicle and maintain permitted attribution.

### 4.4 Booking wizard

1. **Search and vehicle:** chosen pickup/return locations, dates/times, selected vehicle or category and live availability.
2. **Rental options:** extra drivers, child seats, coverage, mileage options and other configured add-ons; delivery, collection or one-way return where available.
3. **Price and promotion:** coupon entry, applied discounts, itemised rental charges, extras, pickup/drop fees and waivers, young-driver surcharge when applicable, VAT and separately identified refundable deposit.
4. **Customer and driver:** verified contact/account, driver details, customer type, requirements, document collection and eligibility guidance.
5. **Review and terms:** summary, payment choice, hold expiry, cancellation policy and explicit agreement to applicable terms.
6. **Payment and result:** Geidea checkout or permitted alternative, then a status appropriate to payment and supplier/staff approval. Confirmation screen includes reference, next steps and access to booking; pending, failed, cancelled, expired and review-needed states must be clear.

The booking must be priced server-side. Use a temporary hold and prevent duplicate submissions. Do not state that payment or a booking is confirmed until verified. Supplier stock subject to approval must be presented as a request pending supplier confirmation.

### 4.5 Offers and promotional pages

- Offer listing and detail pages with dates, eligibility, participating branches/vehicles, restrictions and promotional codes.
- Campaign landing pages in supported languages with tracked links where authorised; show live pricing and do not promise expired or unavailable offers.
- Support long-rental, seasonal, early-booking and corporate offers managed through the pricing engine.

### 4.6 Locations and service areas

- Office directory, maps or map links, address, phone, opening hours, holiday exceptions, available services and directions.
- Individual office pages with applicable vehicles, search and contact options.
- Airport, hotel and customer-address pickup/delivery information, supported zones, lead times, service hours, fees and waiver conditions. Show one-way availability and fees where configured.

### 4.7 Services, information and trust pages

- About Maestro; short/long-term and corporate rental services; delivery/collection; rental requirements; insurance/coverage explanations; accepted payment information; fleet categories and FAQs.
- Contact form, branch contacts, WhatsApp enquiry and emergency support details. Emergency guidance and contact information are configured by Maestro and do not imply automated emergency dispatch.
- Terms and conditions, privacy notice, cookie/tracking notice where applicable, cancellation/refund terms, driver eligibility and accessibility statement. Final wording requires Maestro's approval.
- News/blog or CMS pages where the business wants them; approved multilingual content and SEO metadata.

### 4.8 Account pages

- Login/signup and verification; dashboard; profile/contact preferences; bookings and booking detail; documents; payments/invoices; saved vehicles; enquiries and support requests; notifications; settings and help.
- Use protected routes and authorisation checks. A customer must only access records belonging to their account, including shared devices and direct links.

## 5. Mobile app: navigation and screen list

### 5.1 Navigation

Proposed bottom tabs, subject to design testing:

1. **Home** — search, featured vehicles, new arrivals, offers and quick access to active rentals.
2. **Search** — locations, dates, filters and vehicle results.
3. **Bookings** — upcoming, active, past and cancelled bookings.
4. **Saved** — favourite vehicles and recently viewed where enabled.
5. **Account** — profile, documents, payments, notifications, support and settings.

Place offers and new arrivals on Home and give them dedicated screens; a prominent central search action can be explored in the design prototype. Respect bottom safe areas and the operating system navigation bar.

### 5.2 Onboarding and identity

- Branded splash and short, optional onboarding; an accessible language choice; login/signup by email OTP or mobile OTP; code verification, resend, recovery and profile setup.
- Support browsing without creating an account, subject to Maestro's final booking policy. Provide clear logout and session-expiry behaviour.

### 5.3 Home and discovery

- Branch/delivery search, date/time picker, hero and featured vehicles, categories, new arrivals, campaigns and offers; active-booking card for signed-in users.
- Search/filter/sort, vehicle card, full vehicle gallery/details, availability and price breakdown, saved state and share action.
- Deep links from website, social campaigns, notifications and WhatsApp to the correct authorised screen; gracefully handle an unavailable or expired listing.

### 5.4 Booking and payment

- Date/location summary, extras, promotion, quote breakdown, identity/document checks, review/terms, hold countdown and payment flow.
- Use a Geidea-supported mobile checkout or secure web handoff after confirming SDK/account capabilities. Handle return from checkout, interruptions, pending verification and late provider callbacks; refresh booking status from the server.
- Confirmation or pending-supplier/staff state, reference and next steps. Booking management, detail, cancellation/extension requests and payment history.

### 5.5 Account and assistance

- Profile, verified contacts, language, preferences and security; document upload/view/status; saved cars; enquiries; notifications; invoices and payment records; help and contact.
- Dedicated accident report, service/breakdown request and replacement request flows, with rental selection, location where permitted, urgency, description, photo/document attachments, status timeline and team messages where supported.
- Prominent 24/7 Emergency contact; show service hours for other departments and explain when location permission is needed. Keep emergency actions usable without unnecessary steps.
- Provide camera/photo library/file permissions and clear errors; deny permission gracefully. Secure sensitive content and avoid exposing documents in logs or notification previews.

### 5.6 Interaction and visual quality

- Premium Maestro visual identity, approved car imagery, subtle launch animation, modern transitions, button/gesture feedback and skeletons. Avoid excessive animation or loading delays.
- Respect reduced-motion settings, device safe areas and accessible text sizes. Ensure interactions stay responsive on slower devices and networks.
- Support push notifications only after permission; let customers choose preferences for eligible notifications. Provide a notification inbox and correct deep-link behaviour.

## 6. Shared customer account features

### 6.1 Dashboard

- Upcoming and active rentals, booking/payment/document status, action needed, recent enquiries and support cases, saved vehicles and relevant offers.
- Clear labels for requested, pending supplier confirmation, awaiting payment, confirmed, active, completed and cancelled. Distinguish payment status from booking status.

### 6.2 Bookings

- Booking list and detail, selected vehicle/category and supplier-confirmation status where applicable, office/delivery addresses, dates/times and booking reference.
- Itemised agreed price, paid and due amounts, separate deposit status, invoice/receipt, documents and policies.
- Request extension, cancellation, replacement, support or changes, subject to policy and staff approval; show pending and completed outcomes. No guarantee of automatic approval.
- Handover/return information and checklists, condition photographs and signed documents where enabled and authorised.

### 6.3 Customer documents

- Upload driving licence, Emirates ID or passport, visa where applicable, and other documents required by Maestro for the customer/driver type. Support additional drivers if permitted.
- Show required versus optional, upload guidance, file limits, upload date, document type, expiry if collected, and pending/verified/rejected status with a reason where appropriate.
- Allow viewing/replacing a document under the configured policy; avoid suggesting that upload alone equals verification. Show whether a replacement needs review.
- Admin-uploaded and customer/WhatsApp-submitted documents must appear on the same authorised customer profile. Store securely, require permission checks and avoid public permanent identity-document links. Define retention and deletion rules with Maestro.

### 6.4 Payments, invoices and deposits

- Payment choices available for the particular booking and Geidea merchant setup; online checkout, pay-at-pickup or payment link only where enabled.
- Payment history, pending/success/failure/refund status, receipts/invoices, amounts paid and due. Display rental payment and refundable deposit separately.
- Confirm payment using verified server-side provider status, not only a browser redirect. Support clear handling of abandoned checkout, expired holds, duplicate callbacks, payment after expiry and staff review.
- Confirm Geidea account support for any pre-authorisation or deposit-hold workflow before promising it. Card data must remain with the payment provider.

### 6.5 Saved vehicles and comparisons

- Save and remove favourites from cards and vehicle detail; sync for signed-in users across web and app. Decide whether guest saves are stored locally and how to migrate them after login.
- Saved listings show current availability and price; explain that availability and prices can change. Allow removal of unavailable or discontinued listings without displaying private supplier pricing.
- Optional comparison screen: compare up to a configured number of vehicles by price, category, capacity and features, with the same selected dates/locations.

### 6.6 Enquiries and support requests

- Vehicle-specific WhatsApp enquiry opens a prefilled message without mandatory account or booking form; the customer chooses whether to send it. A tracked anonymous click is not a confirmed customer message.
- Logged-in customer can submit and track website/app enquiries, see their reference, vehicle if relevant, timestamps, status and authorised replies. Decide whether guest contact forms create separate leads and how they link to later accounts without unsafe automatic merging.
- Allow general, sales, fines, accounts/payments, promotions and emergency routing according to configured departments and hours. Do not expose private agent notes.
- Accident, service, breakdown and replacement requests link to the correct rental and have their own statuses, attachments, escalation and staff assignment. Replacement is a request until confirmed.

### 6.7 Notifications

- In-app notification centre and optional email, SMS, push and WhatsApp according to provider capabilities and customer consent/preferences.
- Events: login code, booking request/confirmation, hold expiry, payment status, document action, pickup/return reminder, extension, support update, replacement decision and refund update.
- Keep operational messages distinct from marketing consent. Deep links must enforce login and record-level access. Show unread/read states and delivery failures where appropriate.

## 7. Supplier vehicle experience

- Show approved supplier vehicles together with Maestro's fleet where permitted. Display terms, branch/delivery options, actual price and whether supplier confirmation is required. Supplier disclosure/branding follows Maestro's agreement.
- Do not represent externally managed stock as guaranteed merely because the Maestro database has no conflicting booking. Until a supplier confirms or provides authoritative allocation, show a pending status.
- Customer payment, supplier confirmation, cancellation and refund order must follow the configured agreement. The customer should never see supplier buy rates, commission or internal settlement information.
- Support a supplier-provided replacement, subject to confirmation and applicable inspection/contract changes.

## 8. Modern UI and content standards

- Consistent Maestro colours, typography, spacing, icons, photography, app icon and visual language across customer website and app. Use approved assets and avoid broken or unrelated vehicle images.
- Thoughtful animations for page entrance, loading, tab selection, card hover/rollover and booking transitions; interactive states must remain obvious without motion. Honour reduced-motion preferences.
- Optimise images and media, use responsive sizes and meaningful alternatives, and avoid autoplay video that blocks content or harms mobile performance.
- Include loading, empty, offline/interrupted, error, success and confirmation states for every major journey. Never hide an error behind an indefinite spinner.
- Provide a CMS workflow for approved multilingual pages, offers, vehicle content, branch details, SEO titles/descriptions and media.

## 9. Website and app feature matrix

| Capability | Website | Customer app | Shared backend requirement |
|---|---|---|---|
| English/Arabic, RTL and language preference | Yes | Yes | Translation/content and preference management |
| Email or mobile OTP login | Yes | Yes | OTP provider, abuse protection and secure identity linking |
| Search by date, time and pickup/return location | Yes | Yes | Authoritative availability and office/zone rules |
| Vehicle details, gallery and save listing | Yes | Yes | Fleet catalogue, assets and favourites |
| Seasonal, duration, demand and promotion pricing | Yes | Yes | One versioned, server-side quote engine |
| Booking wizard, hold and confirmation status | Yes | Yes | Shared allocations, holds and state machine |
| Geidea checkout and payment history | Yes | Yes | Verified callbacks, payment records and reconciliation |
| Document upload and verification status | Yes | Yes | Private storage, authorisation and staff review |
| Booking history, invoices and requests | Yes | Yes | Customer-owned records and permission checks |
| Accident, service and replacement requests | Yes | Yes | Case routing, attachments, fleet and rental links |
| Enquiries and vehicle-specific WhatsApp action | Yes | Yes | CRM attribution and confirmed-message distinction |
| Offers and notifications | Yes | Yes | Campaign eligibility, content and delivery controls |
| Supplier fleet and confirmation | Yes | Yes | Partner authority, confirmation, pricing and audit |

## 10. Delivery phases and release boundaries

The platform plan remains the master dependency and acceptance plan. Customer-facing scope is delivered in these aligned stages:

1. **Discovery and audit (platform Phase 0):** confirm the active mobile app, existing features, Maestro policies, supported languages, OTP provider and Geidea account capabilities. Inventory all current pages and routes before redesign.
2. **UX and visual system (Phase 1):** site map, app navigation, customer journey flows, wireframes and approved English/Arabic prototypes; choose imagery, component and motion standards.
3. **Search and catalogue foundation (Phases 2–3):** offices, availability, pricing, search results, vehicle details, offers and saved listing architecture. Ensure supplier confirmation states are supported.
4. **Identity, accounts and booking (Phase 4):** OTP login, secure account linking, customer dashboard, favourites, document upload, booking wizard, holds and statuses. Agree whether guest booking is allowed.
5. **Payments and notifications (Phase 5):** Geidea test checkout and server verification, invoices, payment states, delivery preferences and booking notifications. Confirm deposit capabilities before implementing them.
6. **Rental operations and support (Phases 6–7):** booking management, handover and returns, service/breakdown, accident and replacement requests with routing, documents and status updates.
7. **Mobile and channel completion (Phase 8 and supplier Phase 8A):** modern native/app screens and animations, account sync, push notifications, WhatsApp support and partner fleet flows. Test on the user's attached phone and representative additional devices.
8. **Pilot and launch (Phase 9):** Maestro acceptance, content review, accessibility/performance testing, payment and booking concurrency tests, security, operational training and rollback. Enable live payments after merchant and business approval.

A minimum first public release should be agreed after discovery; visual updates alone must not imply that booking, supplier stock or online payments are production-ready.

## 11. Acceptance and test scenarios

- Verify email and mobile OTP registration, login, expiry, resend limits, incorrect codes, contact changes, recovery and secure account linking; avoid disclosing whether a contact is registered.
- Verify both languages, RTL mixed text, persisted preference, translated content fallback, keyboard/screen reader use, reduced motion and mobile safe areas.
- Search office-to-office and delivery bookings around opening hours, holidays, time-zone boundaries, maintenance/transfer blocks and conflicting rentals; unavailable results must not imply a guarantee.
- Check seasonal and demand rates, duration discounts, add-ons, location fees, waiver conditions, promotions, driver surcharge, tax and deposit against approved examples; validate the same quote on web and app.
- Test hold creation/expiry, concurrent reservations, supplier acceptance/decline/timeout, expired quote and late payment without double-booking or duplicate charges.
- Test Geidea sandbox success, decline, pending, cancellation, callback retries and refunds where enabled, including direct links and app interruption/resume.
- Upload, view, replace and verify documents from different channels; test customer/staff authorisation, storage access and retention rules.
- Test saved vehicle sync, unavailable favourites, enquiry attribution, anonymous WhatsApp clicks, customer support cases and notification deep links.
- Simulate accident, breakdown and replacement, including 24/7 Emergency routing, attachments, location denial, supplier responsibilities and affected future bookings.
- Test loading failures, slow connections, incorrect codes, browser refresh, app restarts, device safe areas and recoverable error messages. Confirm website/app actions never rely on fabricated test data.

## 12. Decisions and inputs needed

- Confirm which app is the live customer app, supported iOS/Android versions, distribution accounts and attached test devices.
- Approve the website sitemap, app tabs, brand assets, media, English/Arabic copy and motion style.
- Choose email and SMS OTP providers, sender identity, international support, recovery process, whether WhatsApp OTP is desired and whether guest checkout is permitted.
- Provide fleet and office details, service zones, delivery/one-way rules, documents and driver eligibility requirements.
- Approve pricing, discounts, fees, taxes, deposits, hold duration, cancellation/refund and supplier confirmation policies.
- Confirm Geidea test credentials and enabled merchant capabilities through a secure channel; do not place secrets in this plan.
- Provide emergency contacts, support routing, accident guidance, communication preferences and document retention/access policies.
- Confirm which features are required for the initial pilot versus later releases, and identify owners for customer service, operations, finance and content approval.
