#!/bin/bash
# Konfigurasi realm "mizan" yang bergantung pada .env.
# Aman dijalankan berulang kali (idempotent).
set -euo pipefail

REALM=mizan
FLOW=mizan-first-broker-login
CFG=/tmp/kcadm.config
KC_INTERNAL_URL="${KC_INTERNAL_URL:-http://keycloak:8080}"

kc() { /opt/keycloak/bin/kcadm.sh "$@" --config "$CFG"; }

log() { echo "[keycloak-setup] $*"; }

kc config credentials --server "$KC_INTERNAL_URL" --realm master \
  --user "$KC_BOOTSTRAP_ADMIN_USERNAME" --password "$KC_BOOTSTRAP_ADMIN_PASSWORD" >/dev/null

# 1. Atribut user (NIP, job title, branch, foto)
log "Mengatur user profile (atribut)"
kc update users/profile -r "$REALM" -f /scripts/user-profile.json
# Pegawai yang masuk lewat auth-service Mega Syariah (LDAP) tidak punya email: username-nya NIP.
# Admin dan Google tetap memakai email sebagai username secara eksplisit.
kc update "realms/$REALM" -s registrationEmailAsUsername=false

# 2. Alur first-broker-login: hanya menautkan ke user yang SUDAH didaftarkan admin.
#    Kalau email tidak ditemukan, login ditolak (tidak ada user baru yang dibuat).
if ! kc get authentication/flows -r "$REALM" --fields alias --format csv --noquotes | grep -qx "$FLOW"; then
  log "Membuat alur $FLOW"
  kc create authentication/flows -r "$REALM" \
    -s alias="$FLOW" -s providerId=basic-flow -s topLevel=true -s builtIn=false \
    -s 'description=Only links to users registered by an admin' >/dev/null
  kc create "authentication/flows/$FLOW/executions/execution" -r "$REALM" -s provider=idp-detect-existing-broker-user >/dev/null
  kc create "authentication/flows/$FLOW/executions/execution" -r "$REALM" -s provider=idp-auto-link >/dev/null
fi
for id in $(kc get "authentication/flows/$FLOW/executions" -r "$REALM" --fields id --format csv --noquotes); do
  kc update "authentication/flows/$FLOW/executions" -r "$REALM" -b "{\"id\":\"$id\",\"requirement\":\"REQUIRED\"}"
done
kc update "realms/$REALM" -s firstBrokerLoginFlow="$FLOW"

# Pesan untuk user yang belum didaftarkan admin
kc create "realms/$REALM/localization/en" -b \
  '{"federatedIdentityUnavailableMessage":"The account {0} is not registered in MIZAN. Please contact an admin to get registered."}'
kc update "realms/$REALM" -s internationalizationEnabled=true -s 'supportedLocales=["en"]' -s defaultLocale=en
# Nama di halaman login Keycloak (realm yang sudah ter-import sebelumnya ikut berubah)
kc update "realms/$REALM" -s displayName=MIZAN

# Pastikan setiap atribut user masuk ke token (untuk realm yang sudah ter-import sebelumnya)
ensure_attr_mapper() {
  local client=$1 attr=$2 cid
  cid=$(kc get clients -r "$REALM" -q clientId="$client" --fields id --format csv --noquotes)
  if ! kc get "clients/$cid/protocol-mappers/models" -r "$REALM" --fields name --format csv --noquotes | grep -qx "$attr"; then
    log "Menambah mapper $attr ke $client"
    kc create "clients/$cid/protocol-mappers/models" -r "$REALM" -b "{
      \"name\":\"$attr\",\"protocol\":\"openid-connect\",\"protocolMapper\":\"oidc-usermodel-attribute-mapper\",
      \"config\":{\"user.attribute\":\"$attr\",\"claim.name\":\"$attr\",\"jsonType.label\":\"String\",
      \"id.token.claim\":\"true\",\"access.token.claim\":\"true\",\"userinfo.token.claim\":\"true\",\"introspection.token.claim\":\"true\"}}" >/dev/null
  fi
}
for client in mizan-admin mizan-mobile; do
  for attr in nip job_title marketing_name division branch area religion picture; do
    ensure_attr_mapper "$client" "$attr"
  done
done

# The identity provider a session came through (Keycloak keeps it as a session note), so Mizan can tell
# someone from the bank's portal, who must be an employee, from someone signing up with Google
for client in mizan-admin mizan-mobile; do
  cid=$(kc get clients -r "$REALM" -q clientId="$client" --fields id --format csv --noquotes)
  if ! kc get "clients/$cid/protocol-mappers/models" -r "$REALM" --fields name --format csv --noquotes | grep -qx identity_provider; then
    log "Menambah mapper identity_provider ke $client"
    kc create "clients/$cid/protocol-mappers/models" -r "$REALM" -b '{
      "name":"identity_provider","protocol":"openid-connect","protocolMapper":"oidc-usersessionmodel-note-mapper",
      "config":{"user.session.note":"identity_provider","claim.name":"identity_provider","jsonType.label":"String",
      "id.token.claim":"true","access.token.claim":"true","userinfo.token.claim":"false","introspection.token.claim":"true"}}' >/dev/null
  fi
done

# Role aplikasi (client "mizan") yang ditambahkan setelah realm ter-import
APP_CID=$(kc get clients -r "$REALM" -q clientId=mizan --fields id --format csv --noquotes)
for role in "admin_user|Mizan admin for accounts and permissions only"; do
  name=${role%%|*}
  if ! kc get "clients/$APP_CID/roles" -r "$REALM" --fields name --format csv --noquotes | grep -qx "$name"; then
    log "Menambah role $name"
    kc create "clients/$APP_CID/roles" -r "$REALM" -s name="$name" -s "description=${role#*|}" >/dev/null
  fi
done

# Login username/password langsung dari form di aplikasi mobile (direct grant). Laravel membaca variabel
# yang sama untuk menampilkan form-nya. Password dicek oleh Keycloak realm mizan: user lokal, atau user
# dari direktori bank kalau realm disambungkan (User Federation LDAP/AD). Tombol portal Mega Syariah
# (MEGASYARIAH_PORTAL_LOGIN) tetap lewat halaman SSO dengan PKCE.
mobile_cid=$(kc get clients -r "$REALM" -q clientId=mizan-mobile --fields id --format csv --noquotes)
# Login lewat auth-service Mega Syariah (MEGASYARIAH_AUTH_URL) juga memakainya: Laravel membuka sesi
# pegawai dengan password acak sekali pakai setelah bank mengonfirmasi NIP-nya.
if [[ "${MOBILE_PASSWORD_LOGIN:-false}" == "true" || -n "${MEGASYARIAH_AUTH_URL:-}" ]]; then
  log "Login password dari mobile: AKTIF"
  kc update "clients/$mobile_cid" -r "$REALM" -s directAccessGrantsEnabled=true
else
  kc update "clients/$mobile_cid" -r "$REALM" -s directAccessGrantsEnabled=false
fi

idp_exists() { kc get "identity-provider/instances/$1" -r "$REALM" >/dev/null 2>&1; }

# Simpan/perbarui identity provider dari file JSON
upsert_idp() {
  local alias=$1 file=$2
  if idp_exists "$alias"; then
    kc update "identity-provider/instances/$alias" -r "$REALM" -f "$file"
  else
    kc create identity-provider/instances -r "$REALM" -f "$file" >/dev/null
  fi
}

# Mapper foto profil dari IdP -> atribut idp_picture (diperbarui setiap login)
ensure_picture_mapper() {
  local alias=$1 mapper_type=$2 claim_key=$3 attr_key=$4
  if ! kc get "identity-provider/instances/$alias/mappers" -r "$REALM" --fields name --format csv --noquotes | grep -qx picture; then
    kc create "identity-provider/instances/$alias/mappers" -r "$REALM" -b "{
      \"name\":\"picture\",\"identityProviderAlias\":\"$alias\",\"identityProviderMapper\":\"$mapper_type\",
      \"config\":{\"syncMode\":\"FORCE\",\"$claim_key\":\"picture\",\"$attr_key\":\"idp_picture\"}}" >/dev/null
  fi
}

disable_idp() {
  if idp_exists "$1"; then
    log "Menonaktifkan $1"
    kc update "identity-provider/instances/$1" -r "$REALM" -s enabled=false
  fi
}

# 3. Google. Alur login pertamanya sendiri: email yang sudah didaftarkan admin langsung ditautkan,
#    email lain dibuatkan user baru. Mizan mengunci user baru itu sampai profilnya diisi dan
#    disetujui admin (App\Services\Signups).
GFLOW=mizan-google-first-login
# The Keycloak image has no awk: plain bash
flow_id() {
  local id alias
  while IFS=, read -r id alias; do
    [[ "$alias" == "$1" ]] && echo "$id"
  done < <(kc get authentication/flows -r "$REALM" --fields id,alias --format csv --noquotes)
  return 0
}
# An earlier version had a "detect existing user" step after "create if unique", which turned
# registered people away with "Invalid username or password": rebuild it once
if [[ -n "$(flow_id "$GFLOW")" ]] && kc get "authentication/flows/$GFLOW/executions" -r "$REALM" --fields displayName --format csv --noquotes | grep -qi "detect existing"; then
  log "Membangun ulang alur $GFLOW"
  idp_exists google && kc update identity-provider/instances/google -r "$REALM" -s firstBrokerLoginFlowAlias="$FLOW"
  kc delete "authentication/flows/$(flow_id "$GFLOW")" -r "$REALM"
  old=$(flow_id mizan-google-link-existing); [[ -n "$old" ]] && kc delete "authentication/flows/$old" -r "$REALM"
fi
if [[ -z "$(flow_id "$GFLOW")" ]]; then
  log "Membuat alur $GFLOW"
  kc create authentication/flows -r "$REALM" \
    -s alias="$GFLOW" -s providerId=basic-flow -s topLevel=true -s builtIn=false \
    -s 'description=Links registered users, creates the rest (locked in Mizan until approved)' >/dev/null
  # A new email gets a user; one that exists already is linked to it (Keycloak's documented pattern)
  kc create "authentication/flows/$GFLOW/executions/execution" -r "$REALM" -s provider=idp-create-user-if-unique >/dev/null
  kc create "authentication/flows/$GFLOW/executions/execution" -r "$REALM" -s provider=idp-auto-link >/dev/null
fi
for id in $(kc get "authentication/flows/$GFLOW/executions" -r "$REALM" --fields id --format csv --noquotes); do
  kc update "authentication/flows/$GFLOW/executions" -r "$REALM" -b "{\"id\":\"$id\",\"requirement\":\"ALTERNATIVE\"}"
done

if [[ "${GOOGLE_ENABLED:-false}" == "true" && -n "${GOOGLE_CLIENT_ID:-}" && -n "${GOOGLE_CLIENT_SECRET:-}" ]]; then
  log "Mengaktifkan login Google"
  cat > /tmp/google.json <<JSON
{
  "alias": "google", "providerId": "google", "displayName": "Google",
  "enabled": true, "trustEmail": true, "storeToken": false,
  "firstBrokerLoginFlowAlias": "$GFLOW",
  "config": {
    "clientId": "$GOOGLE_CLIENT_ID", "clientSecret": "$GOOGLE_CLIENT_SECRET",
    "defaultScope": "openid profile email", "syncMode": "IMPORT", "hideOnLoginPage": "false"
  }
}
JSON
  upsert_idp google /tmp/google.json
  ensure_picture_mapper google google-user-attribute-mapper jsonField userAttribute
else
  log "Login Google tidak aktif (GOOGLE_ENABLED/CLIENT_ID/SECRET kosong)"
  disable_idp google
fi

# 4. SSO Mega Syariah (OIDC). Its first login has its own flow too: the user is made with the NIP the bank
#    gives as its username, or linked to the one that has it already. Mizan then finds the employee by
#    that NIP (App\Services\LoginSync) and turns away anyone who isn't in its employee data.
MFLOW=mizan-megasyariah-first-login
if [[ -z "$(flow_id "$MFLOW")" ]]; then
  log "Membuat alur $MFLOW"
  kc create authentication/flows -r "$REALM" \
    -s alias="$MFLOW" -s providerId=basic-flow -s topLevel=true -s builtIn=false \
    -s 'description=Makes or links the user named after the NIP; Mizan checks it against its employees' >/dev/null
  kc create "authentication/flows/$MFLOW/executions/execution" -r "$REALM" -s provider=idp-create-user-if-unique >/dev/null
  kc create "authentication/flows/$MFLOW/executions/execution" -r "$REALM" -s provider=idp-auto-link >/dev/null
fi
for id in $(kc get "authentication/flows/$MFLOW/executions" -r "$REALM" --fields id --format csv --noquotes); do
  kc update "authentication/flows/$MFLOW/executions" -r "$REALM" -b "{\"id\":\"$id\",\"requirement\":\"ALTERNATIVE\"}"
done

if [[ -n "${MEGASYARIAH_BASE_URL:-}" && -n "${MEGASYARIAH_REALM:-}" && -n "${MEGASYARIAH_CLIENT_ID:-}" && -n "${MEGASYARIAH_CLIENT_SECRET:-}" ]]; then
  log "Mengaktifkan login Mega Syariah ($MEGASYARIAH_BASE_URL, realm $MEGASYARIAH_REALM)"
  pub="$MEGASYARIAH_BASE_URL/realms/$MEGASYARIAH_REALM"
  # Alamat untuk komunikasi server-ke-server (bisa beda dengan alamat publik, misalnya saat dev)
  int="${MEGASYARIAH_INTERNAL_BASE_URL:-$MEGASYARIAH_BASE_URL}/realms/$MEGASYARIAH_REALM"
  cat > /tmp/megasyariah.json <<JSON
{
  "alias": "megasyariah", "providerId": "oidc", "displayName": "Mega Syariah",
  "enabled": true, "trustEmail": true, "storeToken": false,
  "firstBrokerLoginFlowAlias": "$MFLOW",
  "config": {
    "clientId": "$MEGASYARIAH_CLIENT_ID", "clientSecret": "$MEGASYARIAH_CLIENT_SECRET",
    "clientAuthMethod": "client_secret_post",
    "issuer": "$pub",
    "authorizationUrl": "$pub/protocol/openid-connect/auth",
    "logoutUrl": "$pub/protocol/openid-connect/logout",
    "tokenUrl": "$int/protocol/openid-connect/token",
    "userInfoUrl": "$int/protocol/openid-connect/userinfo",
    "jwksUrl": "$int/protocol/openid-connect/certs",
    "useJwksUrl": "true", "validateSignature": "true",
    "pkceEnabled": "true", "pkceMethod": "S256",
    "defaultScope": "openid profile email", "syncMode": "IMPORT",
    "backchannelSupported": "false", "hideOnLoginPage": "false"
  }
}
JSON
  upsert_idp megasyariah /tmp/megasyariah.json
  ensure_picture_mapper megasyariah oidc-user-attribute-idp-mapper claim user.attribute
else
  log "Login Mega Syariah tidak aktif (MEGASYARIAH_* belum diisi)"
  disable_idp megasyariah
fi

log "Selesai"
