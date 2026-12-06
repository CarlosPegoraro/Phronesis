#!/usr/bin/env sh
set -eu
cd "$(dirname "$0")/.."
if [ ! -f .env ]; then cp .env.example .env; fi
docker compose build app web
current_app_key=$(sed -n 's/^APP_KEY=//p' .env)
if [ -z "$current_app_key" ]; then
 generated_app_key=$(docker compose run --rm --no-deps app php -r 'echo "base64:".base64_encode(random_bytes(32));')
 sed -i "s|^APP_KEY=.*|APP_KEY=$generated_app_key|" .env
fi
docker compose up -d
docker compose exec -T app php artisan migrate --force
docker compose exec -T app php artisan db:seed --force
docker compose exec -T app php artisan db:seed --class=CourseCommunitySeeder --force
docker compose exec -T app php artisan communities:review-catalog --apply
echo "Phronesis: http://localhost:5100 | Mailpit: http://localhost:5102"
