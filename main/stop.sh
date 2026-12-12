#!/usr/bin/env bash
set -euo pipefail

# Always run from this script's directory (main/)
cd "$(dirname "$(readlink -f "$0")")"

echo "========================================"
echo " Volleyball Team Manager - Stop"
echo "========================================"
echo

if ! command -v docker >/dev/null 2>&1; then
  echo "[ERROR] Docker not found. Install Docker Desktop and enable WSL integration."
  exit 1
fi

if [[ ! -f compose.yaml ]]; then
  echo "[ERROR] compose.yaml not found."
  echo "Place stop.sh inside the main/ folder (where compose.yaml lives)."
  exit 1
fi

echo "Stopping containers..."
docker compose down

echo
echo "Containers stopped. Database volume is kept."
echo '(Use "docker compose down -v" only if you intentionally want to wipe DB data.)'
