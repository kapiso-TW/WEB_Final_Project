#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$(readlink -f "$0")")"

echo "========================================"
echo " Volleyball Team Manager - Daily Start"
echo "========================================"
echo

if ! command -v docker >/dev/null 2>&1; then
  echo "[ERROR] Docker not found. Install Docker Desktop and enable WSL integration."
  exit 1
fi

if ! docker info >/dev/null 2>&1; then
  echo "[ERROR] Docker daemon is not running. Start Docker Desktop first."
  exit 1
fi

if [[ ! -f compose.yaml ]]; then
  echo "[ERROR] compose.yaml not found."
  echo "Place start.sh inside the main/ folder (where compose.yaml lives)."
  exit 1
fi

if [[ ! -f .env ]]; then
  echo "[ERROR] .env not found. Run first_time.sh once, or: cp .env.example .env"
  exit 1
fi

echo "[1/4] Building and starting containers..."
docker compose up -d --build

echo
echo "[2/4] Waiting for MySQL..."
for i in $(seq 1 30); do
  if docker compose exec -T db mysqladmin ping -h localhost -uroot -proot_password --silent >/dev/null 2>&1; then
    echo "      MySQL is ready."
    break
  fi
  if [[ "$i" -eq 30 ]]; then
    echo "[ERROR] MySQL did not become ready. Check: docker compose logs db"
    exit 1
  fi
  sleep 2
done

echo
echo "[3/4] Composer + migrations..."
docker compose exec -T app composer install
HOST_UID="$(id -u)"
HOST_GID="$(id -g)"
docker compose exec -T -u root app sh -lc "
  mkdir -p storage/logs storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache
  chown -R ${HOST_UID}:${HOST_GID} /var/www
  chmod -R a+rwX storage bootstrap/cache
"
docker compose exec -T -u root app php artisan config:clear
docker compose exec -T -u root app php artisan migrate --seed --force

echo
echo "[4/4] Service status:"
docker compose ps

echo
echo "----------------------------------------"
echo " App:  http://localhost:8000"
echo " Vite: http://localhost:5173"
echo "----------------------------------------"
echo "Done."
