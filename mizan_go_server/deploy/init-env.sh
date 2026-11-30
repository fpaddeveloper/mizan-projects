#!/usr/bin/env bash
# Membuat .env server dari .env.std.example: domain diisi, semua key dan password internal dibuat acak.
# Yang tetap diisi manual (kalau dipakai): auth-service bank, SSO portal, SUPER_ADMIN_EMAIL.
#
#   bash deploy/init-env.sh mizan.bank.co.id
set -euo pipefail
cd "$(dirname "$0")/.."

domain=${1:-}
domain=${domain#https://}
domain=${domain%/}
[[ -n "$domain" ]] || { sed -n '2,5p' "$0"; exit 1; }
[[ ! -e .env ]] || { echo ".env sudah ada. Hapus dulu kalau memang mau dibuat ulang (APP_KEY lama akan hilang)."; exit 1; }
command -v openssl >/dev/null || { echo "openssl belum terpasang."; exit 1; }

rand() { openssl rand -hex "${1:-24}"; }
umask 077
awk -v domain="$domain" \
    -v app_key="base64:$(openssl rand -base64 32)" \
    -v db="$(rand)" -v kcdb="$(rand)" \
    -v kcsecret="$(rand)" \
    -v rid="$(( (RANDOM << 15 | RANDOM) % 900000 + 100000 ))" -v rkey="$(rand 10)" -v rsecret="$(rand)" '
  function set(v) { $0 = substr($0, 1, index($0, "=")) v }
  /^SITE_DOMAIN=/                { set(domain) }
  /^APP_URL=/                    { set("https://" domain) }
  /^MEGASYARIAH_BASE_URL=/       { set("https://" domain "/sso") }
  /^APP_KEY=/                    { set(app_key) }
  /^DB_PASSWORD=/                { set(db) }
  /^KEYCLOAK_DB_PASSWORD=/       { set(kcdb) }
  /^KEYCLOAK_ADMIN_CLIENT_SECRET=/ { set(kcsecret) }
  /^REVERB_APP_ID=/              { set(rid) }
  /^REVERB_APP_KEY=/             { set(rkey) }
  /^REVERB_APP_SECRET=/          { set(rsecret) }
  { print }
' .env.std.example > .env

echo ".env dibuat untuk https://$domain"
echo
echo "Konsol Keycloak: https://$domain/sso/admin"
echo "  username: admin"
echo "  password: Kc1#2026 (KC_ADMIN_PASSWORD di .env)"
echo
echo "Simpan .env di tempat aman (APP_KEY dibutuhkan untuk membuka foto chat)."
echo "Isi manual kalau dipakai: MEGASYARIAH_AUTH_* (login NIP bank), SUPER_ADMIN_EMAIL."
