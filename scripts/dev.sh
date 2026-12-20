#!/bin/sh
# Host loop for `composer dev`.
# .env.local is written for the Docker network (hostname redis, phpredis).
# This machine has no phpredis extension and cannot bind port 80, so the
# process uses Predis and the published database ports instead.
set -e
cd "$(dirname "$0")/.."

if [ ! -f .env.local ]; then
    echo "composer dev needs .env.local" >&2
    exit 1
fi

set -a
# shellcheck disable=SC1091
. ./.env.local
set +a

export APP_ENV=local
export DB_HOST=127.0.0.1
export DB_PORT=54322
export REDIS_HOST=127.0.0.1
export REDIS_PORT=63792
export REDIS_CLIENT=predis

exec bunx concurrently -c "#93c5fd,#c4b5fd,#fb7185,#fdba74" \
    "php artisan serve --host 0.0.0.0 --port 8082" \
    "php artisan queue:listen --tries=1" \
    "bun run dev" \
    "php artisan reverb:start --debug" \
    --names=server,queue,vite,reverb --kill-others
