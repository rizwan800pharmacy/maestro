# Maestro Rent a Car — isolated client demonstration

This is a separate application copy. Its Compose project is `maestro-demo`; it does not mount LOGISTI source, use its databases or attach to its Docker network. No original environment files or provider credentials were copied.

## Start

From this directory:

```sh
docker compose up -d --build
docker compose ps
```

The first build downloads dependencies. Database migrations and repeatable demo seeds run on startup. Named volumes preserve rentals and conversations on subsequent starts.

| Workspace | Local URL |
| --- | --- |
| Public rental website | http://localhost:3200 |
| Rental operations | http://localhost:3200/operations |
| WhatsApp support panel | http://localhost:3210/inbox |
| Rental API health | http://localhost:8200/api/v1/health |
| WhatsApp backend | http://localhost:8210 |

Demo login for operations and the support panel:

- Email: `demo@maestro.local`
- Password: set `DEMO_ADMIN_PASSWORD` in your local environment before seeding.

Stop only this project with `docker compose stop`. Run Compose from this directory, or specify `-f maestro-demo/compose.yml` from the parent directory.

## What is included

- Responsive black-and-gold website using Maestro's public logo and six actual vehicle photos, saved locally.
- Date, branch and category filters; daily, weekly and monthly sample rates.
- Vehicle detail and request form with server-calculated prices, VAT and separate refundable deposit.
- PostgreSQL vehicle inventory, customer records and rental records.
- Operations dashboard, fleet creation/editing, customer creation/document verification, rental requests, confirmation, checkout, return and cancellation.
- Customer search, rental history and CSV rental export.
- 10 fictional fleet units, 8 fictional customers, 9 sample rentals and 4 sample WhatsApp conversations.
- WhatsApp agent vehicle finder connected through the authenticated support backend to the rental API. Filters include dates, branch, category, model and daily budget.
- Select up to three cars, copy a public comparison link, or prepare a WhatsApp reply in the selected conversation.
- Rental customer context matched by phone, with rental history and a button to prepare rental details.
- Local demonstration text messages: pressing Send saves the message in the demo inbox. No Meta account is configured and no message is delivered externally.
- Rental form UTM fields are recorded when supplied in its page URL.

All prices, plates, customer contacts, license numbers and payment labels are fictional. These are not Maestro's confirmed commercial rates. Real photos and company contact/branch information were referenced from https://maestrorentcar.com/ on 14 December 2026.

## Demonstration walkthrough

1. Open the public site. Point out the real Maestro vehicle photography and the Dubai/Abu Dhabi locations.
2. Select dates and choose Economy, SUV, Luxury or Sports. Switch rate periods. Explain that weekly prices are charged in seven-day blocks and monthly prices in thirty-day blocks, rounded up.
3. Open a car and review its estimated rental total, VAT, deposit and mileage allowance. Submit a request with a fictional contact.
4. Open Operations with the demo login. The new request and customer appear in the database-backed screens.
5. Open Customers, choose **Edit / verify documents**, add a demo license number and expiry after the rental return date, and mark verified.
6. In Rentals, confirm the request, check out the vehicle, then return it. Each transition is validated by the API. Cancel an unconfirmed request to release its date hold.
7. Open the WhatsApp panel, sign in with the same credentials, and select Sofia's or Emma's conversation.
8. Click **Find vehicles**. Search dates, branch and budget; choose up to three matching cars. Click **Prepare WhatsApp reply**.
9. Review the prepared draft in the composer. Press Send to demonstrate local message persistence. It is not sent to a real phone.
10. Open the copied comparison link. It displays the selected vehicles and rechecks availability. Request a car from the shortlist.
11. Open the customer side panel to see phone-matched rental history and prepare rental details.

For a simple fleet search with many results, choose dates at least three weeks ahead of today; seeded active and confirmed rentals occupy some cars in the coming days.

## Booking rules

Dates represent rental days; the return date is exclusive. The shortest rental is one day. Requested, confirmed and active rentals reserve the vehicle for their date range. Adjacent rentals are permitted. Reservation writes lock the vehicle row to serialize competing requests in PostgreSQL. Maintenance/inactive vehicles cannot be requested. Confirmation requires a verified customer and a license valid through the return date. Public requests cannot overwrite an existing customer profile or set prices/status/payment labels.

The public website uses the Next.js backend proxy, and the agent panel calls the support backend. The integration secret is only sent server-to-server. Private customer and operational records require login; public fleet payloads exclude plates and odometers.

## Checks

```sh
docker compose exec web npm run typecheck
docker compose exec web npm run build
docker compose exec api php artisan test --filter=RentalDemoTest
docker compose exec support-panel npm run build
```

The original warehouse administration, social publishing and identity source is retained in this separate copy for future adaptation. The client demo navigation uses the new rental workspace. Social campaign publishing and autonomous rental chatbots are not configured for this demo. The public WhatsApp contact button links to Maestro's existing public contact link. No payment gateway, live WhatsApp delivery, signed rental contract, fines/Salik reconciliation or real document validation is enabled.

## Isolation

Host ports: `3200`, `3210`, `8200`, `8210`, all bound to loopback. PostgreSQL/MySQL have no published host ports. The Compose network and volumes are scoped to `maestro-demo`. API/application keys and the support integration token are generated independently in this folder's `.env`.

## CRM and marketing

Sign in to Operations and open CRM leads, Marketing & campaigns, Social publishing or Social accounts. New website rental requests create CRM leads with UTM fields. The campaign, accounts and posts marked Demo are illustrative. Social publishing is simulated with demo mode; live account connection and delivery require the client’s official provider setup and credentials. Scheduled publishing requires a configured scheduler and has not been enabled in this isolated demo.

## VPS deployment

The isolated Maestro Compose project is installed at `/opt/maestro-stage` on `srv2133619.hstgr.cloud`. Its public deployment uses `compose.staging.yml` plus `compose.public.yml`, and serves `https://maestroren.omniservex.com` and `/support/inbox`. The project has separate PostgreSQL and MySQL volumes and separate application keys. The root-only `.env.stage` contains the generated administrator password and references to the existing LOGISTI Meta credentials; do not copy this file into source control or browser code.

`MAESTRO_SOCIAL_LIVE=true` enables real social publishing independently of the OTP demo flag. Posts sent or scheduled by a user can reach the connected LOGISTI Facebook and Instagram accounts. Test records are drafts; no post was published during deployment. The existing Meta tokens passed read-only account checks; successful publishing still depends on provider permissions and content validation. The WhatsApp panel remains in local simulation mode and does not send real messages. LinkedIn, AI, outbound email, payment and real customer OTP delivery require additional configuration.

To inspect service status on the VPS, use `docker compose --env-file .env.stage -f compose.staging.yml -f compose.public.yml ps` from `/opt/maestro-stage`. The production web and support routes use the existing Traefik HTTPS proxy. Do not run the private `compose.preview.yml` overlay on the public deployment unless you intend to remove public routing and simulate social publication.

### Maestro AI post generation

The Maestro API connects to the existing VPS Ollama service through the Docker host gateway at port `32768` and uses `qwen2.5:1.5b`. The active default provider belongs to the Maestro organization. The port is a published Docker port; if the Ollama container is recreated with a different published port, set `OLLAMA_HOST_PORT` in the private VPS environment and recreate only the Maestro API. Generated text is for review; generating does not publish a post.
