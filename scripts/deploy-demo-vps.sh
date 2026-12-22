#!/bin/sh
# Executed from an immutable GitHub checkout by the restricted deployment key.
set -eu
cd "$(dirname "$0")/.."
umask 077
cp /opt/maestro-demo-vps/.env.stage .env.stage
chmod 600 .env.stage
compose() { docker compose --env-file .env.stage -f compose.staging.yml -f compose.public.yml -f compose.release.yml -f compose.demo.yml "$@"; }
compose build api web whatsapp-backend support-panel worker
backup_dir="/opt/maestro-ci-backups/$(date -u +%Y%m%dT%H%M%SZ)"
mkdir -p "$backup_dir"
docker exec maestro-stage-postgres-1 sh -c 'pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB" -Fc' > "$backup_dir/database.dump"
docker exec maestro-stage-support-mysql-1 sh -c 'export MYSQL_PWD="$MYSQL_ROOT_PASSWORD"; exec mysqldump -uroot --single-transaction --routines --triggers --no-tablespaces "$MYSQL_DATABASE"' > "$backup_dir/support.sql"
compose run --rm --no-deps api php artisan migrate --force
compose up -d --no-deps api api-nginx whatsapp-backend support-panel web worker caddy
# The scheduler remains off on this copy until the old deployment is retired.
for i in $(seq 1 30); do
  if docker exec maestro-stage-web-1 wget -q -O /dev/null http://127.0.0.1:3000/ && docker exec maestro-stage-api-nginx-1 wget -q -O /dev/null http://127.0.0.1/api/v1/health; then
    echo "Deployment healthy; database backups: $backup_dir"
    exit 0
  fi
  sleep 2
done
echo "Deployment did not become healthy; database backups: $backup_dir" >&2
exit 1
