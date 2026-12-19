#!/usr/bin/env sh
set -eu

COMPOSE_FILE=${COMPOSE_FILE:-compose.production.yml}

docker compose --env-file .env.production -f "$COMPOSE_FILE" pull
docker compose --env-file .env.production -f "$COMPOSE_FILE" run --rm api php artisan migrate --force
docker compose --env-file .env.production -f "$COMPOSE_FILE" up -d --remove-orphans
docker compose --env-file .env.production -f "$COMPOSE_FILE" exec -T api php artisan optimize
docker compose --env-file .env.production -f "$COMPOSE_FILE" exec -T horizon php artisan horizon:terminate
docker compose --env-file .env.production -f "$COMPOSE_FILE" ps
