# Maestro demo deployment

The isolated Docker deployment uses `MAESTRO_DOMAIN` in the server's root-only `/opt/maestro-demo-vps/.env.stage` file. Currently it is `demo.maestrorentcar.com`; the existing main site is independent.

GitHub Actions checks the web types and fixtures on pushes to `main`, then deploys that exact commit through a command-restricted SSH key. The server builds the production images, backs up PostgreSQL and the support-panel database, applies migrations, restarts the demo services, and checks health. Media and databases are persistent Docker volumes, not part of the Git repository. Backups are under `/opt/maestro-ci-backups`.

The demo is a point-in-time copy of the prior server, not a synchronization service. Its scheduler and live social publishing are deliberately disabled while both copies exist, to avoid duplicate scheduled actions. The background worker handles newly queued demo work.

When ready to switch the primary domain, first verify the demo, plan the final data migration and DNS cutover, and update `MAESTRO_DOMAIN` in the root-only environment file. Deploy again so the public site URL is baked into the web build and Caddy can obtain the new certificate. Update provider webhooks, app API endpoints and callback allowlists as applicable; do not enable duplicate workers on both servers.

Never commit `.env.stage`, database dumps, signing keys, credentials or uploaded private documents. GitHub Actions uses a separate deployment key restricted to the server's validated deployment gateway.
