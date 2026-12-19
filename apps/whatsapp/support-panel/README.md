# LOGISTI Support Panel

This is the standalone operator workspace for WhatsApp conversations, departments, agents, assignments, transfers, templates and delivery history. Its paired Laravel service is in `../backend`.

## Boundaries

- Meta credentials and the WhatsApp webhook belong to the support API, never to this browser app.
- LOGISTI remains the source of truth for customers, suppliers, warehouses, bookings and payments.
- The support API resolves a conversation participant against LOGISTI through the central identity/integration contract.
- Do not copy `.env`, certificates, `node_modules`, or `dist` from the reference project into source control.

## Local run

```bash
cp .env.example .env
npm install
npm run dev -- --host 0.0.0.0 --port 3010
```

Set `VITE_API_BASE` to the support API URL. The old reference panel routes are served by the paired backend in this product boundary; the LOGISTI customer-context adapter remains documented in `docs/12-whatsapp-support-integration.md`.
