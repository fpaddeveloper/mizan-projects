#!/usr/bin/env bash
# Di VPS: build image dari kode yang baru dikirim, migrasi database, lalu jalankan semuanya.
set -euo pipefail
cd "$(dirname "$0")/.."
C="docker compose -f compose.std.yaml"

# File yang wajib ada sebelum build (lihat README serah terima, bagian A4)
for f in secrets/tls/server.crt secrets/tls/server.key secrets/firebase-service-account.json; do
  [[ -s $f ]] || { echo "GAGAL: $f belum ada."; exit 1; }
done
grep -q '"type": *"service_account"' secrets/firebase-service-account.json \
  || { echo "GAGAL: secrets/firebase-service-account.json bukan service account Firebase."; exit 1; }

$C build
$C up -d --wait db redis keycloak
$C run --rm keycloak-setup
$C run --rm --no-deps app php artisan migrate --force
$C up -d --remove-orphans --wait
docker image prune -f >/dev/null

url=$(grep -E '^APP_URL=' .env | cut -d= -f2-)
echo "STD jalan di $url (revisi $(cut -c1-7 REVISION 2>/dev/null))"
