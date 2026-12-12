#!/usr/bin/env bash
set -euo pipefail

echo "========================================"
echo " Volleyball Team Manager - First Setup"
echo "========================================"
echo
echo "Prerequisites: Docker Desktop running + WSL integration enabled for Ubuntu."
echo

if ! command -v docker >/dev/null 2>&1; then
  echo "[ERROR] Docker not found."
  echo "Install Docker Desktop on Windows, enable WSL integration for Ubuntu, then retry."
  exit 1
fi

if ! docker info >/dev/null 2>&1; then
  echo "[ERROR] Docker daemon is not running. Start Docker Desktop first."
  exit 1
fi

if ! command -v git >/dev/null 2>&1; then
  echo "[ERROR] git not found. Run: sudo apt update && sudo apt install -y git"
  exit 1
fi

SCRIPT_DIR="$(cd "$(dirname "$(readlink -f "$0")")" && pwd)"

# If this script already lives next to compose.yaml, set up THAT copy.
# Do not clone or git checkout again — a previous chown to www-data
# makes git fail for the Ubuntu user.
if [[ -f "${SCRIPT_DIR}/compose.yaml" ]]; then
  MAIN_DIR="${SCRIPT_DIR}"
  echo "Using existing project: ${MAIN_DIR}"
else
  REPO_URL="https://github.com/kapiso-TW/WEB_Final_Project.git"
  PROJECTS_DIR="${HOME}/projects"
  REPO_DIR="${PROJECTS_DIR}/WEB_Final_Project"
  BRANCH="main"
  MAIN_DIR="${REPO_DIR}/main"

  echo "[clone] Ensuring ${PROJECTS_DIR} ..."
  mkdir -p "${PROJECTS_DIR}"

  if [[ ! -d "${REPO_DIR}/.git" ]]; then
    echo "[clone] Cloning into ${REPO_DIR} ..."
    git clone --branch "${BRANCH}" "${REPO_URL}" "${REPO_DIR}"
  else
    echo "[clone] Repository already at ${REPO_DIR}, not switching branches."
  fi

  if [[ ! -f "${MAIN_DIR}/compose.yaml" ]]; then
    echo "[ERROR] ${MAIN_DIR}/compose.yaml not found."
    exit 1
  fi
fi

cd "${MAIN_DIR}"

echo
echo "[1/6] Creating / normalizing .env ..."
if [[ ! -f .env ]]; then
  if [[ ! -f .env.example ]]; then
    echo "[ERROR] .env.example not found."
    exit 1
  fi
  cp .env.example .env
  echo "      .env created from .env.example"
else
  echo "      .env already exists."
fi

ensure_env() {
  local key="$1"
  local value="$2"
  if grep -qE "^${key}=" .env; then
    sed -i "s|^${key}=.*|${key}=${value}|" .env
  else
    printf '\n%s=%s\n' "${key}" "${value}" >> .env
  fi
}

ensure_env "APP_ENV" "local"
ensure_env "APP_DEBUG" "true"
ensure_env "APP_URL" "http://localhost:8000"
ensure_env "DB_CONNECTION" "mysql"
ensure_env "DB_HOST" "db"
ensure_env "DB_PORT" "3306"
ensure_env "DB_DATABASE" "volleyball"
ensure_env "DB_USERNAME" "volleyball_app"
ensure_env "DB_PASSWORD" "volleyball_password"
echo "      APP_ENV=local and MySQL settings applied."
echo "      Set GEMINI_API_KEY in .env if you need AI analysis."

echo
echo "[2/6] Building and starting containers..."
docker compose up -d --build

echo
echo "[3/6] Waiting for MySQL..."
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
echo "[4/6] Installing PHP dependencies..."
docker compose exec -T app composer install

echo
echo "[5/6] App key + writable storage..."
# Previous runs chowned files to www-data, so the Ubuntu user cannot chmod them.
# Fix ownership from inside the container as root, then make runtime dirs writable.
HOST_UID="$(id -u)"
HOST_GID="$(id -g)"
docker compose exec -T -u root app sh -lc "
  mkdir -p storage/logs storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache
  chown -R ${HOST_UID}:${HOST_GID} /var/www
  chmod -R a+rwX storage bootstrap/cache
"
docker compose exec -T -u root app php artisan key:generate --force
docker compose exec -T -u root app php artisan config:clear

echo
echo "[6/6] Running migrations (with seed)..."
docker compose exec -T -u root app php artisan migrate --seed --force

echo
echo "Service status:"
docker compose ps

echo
echo "----------------------------------------"
echo " First-time setup finished."
echo " Project path: ${MAIN_DIR}"
echo " App:  http://localhost:8000"
echo " Vite: http://localhost:5173"
echo
echo " Daily use (from main/):"
echo "   ./start.sh"
echo "   ./stop.sh"
echo "----------------------------------------"
