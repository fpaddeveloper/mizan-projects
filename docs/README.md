# Mizan Go: Serah Terima

Folder ini berisi dua project:

| Folder | Isi |
|---|---|
| `mizan_go_server/` | Backend dan halaman admin (Laravel 13 dengan Octane/FrankenPHP, Livewire 4), login terpusat Keycloak 26, chat realtime Reverb, PostgreSQL 18, Redis 8 (cache dan queue). Semua berjalan di Docker. |
| `mizan_go_mobile/` | Aplikasi Android dan iOS (Flutter). Berbicara dengan server lewat API. |

```
   HP (Mizan Go)  ──HTTPS──►  https://<domain>
                                │
                              Caddy (TLS)
                    ┌───────────┼──────────────┐
                 /sso/*      /app/*         selain itu
                Keycloak     Reverb      Laravel Octane (admin + API)
                    └───────────┴──────┬───────┘
                            PostgreSQL + Redis
```

Satu domain melayani semuanya. Aplikasi mobile hanya perlu tahu alamat domain itu; alamat Keycloak, client ID,
dan key chat diambil dari server saat aplikasi berjalan.

Urutan yang disarankan: **pasang server dulu** (bagian A), lalu **build aplikasi** yang mengarah ke server itu
(bagian B).

### Status push notification

| Platform | Status | Yang perlu dilakukan |
|---|---|---|
| Android | Siap | Pasang file Firebase di server (A4) dan aplikasi (B4) |
| iPhone | **Kode sudah siap untuk APNs**, belum diaktifkan | Butuh akun Apple Developer Program perusahaan, lalu ikuti B4b. **Tidak perlu mengubah kode** |

Selama APNs belum aktif, iPhone tetap mendapat notifikasi: aplikasi menanyakan notifikasi yang terlewat ke server,
dan memasang reminder harian sendiri. Setelah APNs aktif, aplikasi beralih sendiri ke push, sama seperti Android.

### Ringkasan instalasi server

```bash
cd /opt/mizan                                         # folder mizan_go_server di server
bash deploy/init-env.sh mizan.bank.co.id              # A3: .env terisi otomatis
mkdir -p secrets/tls                                  # A4: TLS
cp sertifikat.crt secrets/tls/server.crt
cp sertifikat.key secrets/tls/server.key
cp service-account.json secrets/firebase-service-account.json   # A4: Firebase
bash deploy/remote-deploy.sh                          # A5: build dan jalankan
docker compose -f compose.std.yaml exec app php artisan db:seed --force   # A6: data awal
```

Lalu buka `https://mizan.bank.co.id` dan login dengan `pegawai1@mizan.account` / `Pegawai1#2026`.

### Akun yang tersedia setelah instalasi

| Untuk | Login | Password |
|---|---|---|
| Admin web Mizan (super admin) | `pegawai1@mizan.account` | `Pegawai1#2026`, ganti setelah login pertama |
| Konsol Keycloak (`https://<domain>/sso/admin`) | `admin` | `Kc1#2026` (`KC_ADMIN_PASSWORD` di `.env`) |

Keycloak memakai `KC_ADMIN_PASSWORD` saat pertama kali dinyalakan, dan setup di `deploy/remote-deploy.sh` login
dengan password itu setiap deploy. Kalau password admin Keycloak diganti di konsol, ganti juga nilainya di `.env`.

---

## A. Server

### A1. Yang dibutuhkan

- Server Linux (Ubuntu 22.04/24.04 atau sejenis), minimal 4 vCPU, 8 GB RAM, 40 GB disk.
- Docker Engine dan plugin Docker Compose v2 (`docker compose version`).
- Domain, misalnya `mizan.bank.co.id`, dengan record DNS `A` ke IP server.
- Port 80 dan 443 terbuka ke internet.
- Sertifikat TLS untuk domain itu (file `.crt` dan `.key`). Bisa dari CA perusahaan, atau Cloudflare Origin
  Certificate kalau domain di belakang Cloudflare.
- Akses keluar ke `quay.io`, Docker Hub, `packagist.org`, dan `registry.npmjs.org` saat build.

PHP, Composer, dan Node **tidak** perlu dipasang di server; semuanya ada di dalam image Docker.

### A2. Salin kode ke server

```bash
# di server, sekali saja
sudo mkdir -p /opt/mizan && sudo chown "$USER" /opt/mizan

# dari komputer Anda
scp -r mizan_go_server/. user@server:/opt/mizan/
# atau: zip, upload, lalu unzip di /opt/mizan

ssh user@server
cd /opt/mizan
```

User di server harus boleh menjalankan `docker` (anggota grup `docker`, atau pakai `sudo`).

### A3. Buat file `.env`

```bash
bash deploy/init-env.sh mizan.bank.co.id     # ganti dengan domain Anda
```

Skrip ini membuat `.env` (hanya bisa dibaca pemiliknya) dan langsung mengisi:

| Terisi otomatis | Nilai |
|---|---|
| `SITE_DOMAIN`, `APP_URL`, `MEGASYARIAH_BASE_URL` | Dari domain yang diberikan |
| `APP_KEY` | Acak. **Simpan baik-baik**: foto chat dienkripsi dengan kunci ini |
| `DB_PASSWORD`, `KEYCLOAK_DB_PASSWORD` | Acak |
| `KEYCLOAK_ADMIN_CLIENT_SECRET` | Acak |
| `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET` | Acak |

Skrip menolak jalan kalau `.env` sudah ada, supaya `APP_KEY` tidak tertimpa. Sisanya hanya diisi kalau dipakai,
dengan mengedit `.env` (`nano .env`):

| Variabel | Arti |
|---|---|
| `MEGASYARIAH_AUTH_URL` + `MEGASYARIAH_AUTH_API_KEY` + `MEGASYARIAH_AUTH_CLIENT_ID` + `MEGASYARIAH_AUTH_CLIENT_SECRET` | Login dengan NIP lewat auth-service bank. `MEGASYARIAH_AUTH_VERSION`: `v1` NIP + password, `v2` + kode authenticator, `v3` NIP + kode saja. Kosongkan URL untuk mematikan |
| `MOBILE_PASSWORD_LOGIN=true` | Form username + password akun Keycloak Mizan (kalau auth-service bank tidak dipakai) |
| `MEGASYARIAH_PORTAL_LOGIN=true` | Tombol yang membuka SSO berbasis OIDC di browser. Butuh `MEGASYARIAH_BASE_URL`, `MEGASYARIAH_REALM`, `MEGASYARIAH_CLIENT_ID`, `MEGASYARIAH_CLIENT_SECRET` dari tim SSO. Set `false` kalau tidak ada |
| `SUPER_ADMIN_EMAIL`, `SUPER_ADMIN_NAME` | Opsional: super admin tambahan dengan email sendiri (lihat A6) |

Nilai bawaan `MEGASYARIAH_*` di contoh mengarah ke realm tiruan `megasyariah-mock` (untuk uji coba). Untuk
production, isi dengan SSO yang asli atau kosongkan `MEGASYARIAH_CLIENT_ID` dan set
`MEGASYARIAH_PORTAL_LOGIN=false`. Realm tiruan itu berisi user uji dengan password `password`; kalau tidak
dipakai, hapus `docker/keycloak/import/megasyariah-mock-realm.json` **sebelum** start pertama.


### A4. Sertifikat TLS dan Firebase (wajib)

Tiga file ini wajib ada sebelum build:

| File | Isi |
|---|---|
| `secrets/tls/server.crt` | Sertifikat HTTPS untuk domain (dari IT bank / CA, atau Cloudflare Origin Certificate) |
| `secrets/tls/server.key` | Private key sertifikat itu |
| `secrets/firebase-service-account.json` | Service account Firebase untuk push notification |

```bash
mkdir -p secrets/tls
cp /path/ke/sertifikat.crt secrets/tls/server.crt
cp /path/ke/sertifikat.key secrets/tls/server.key
chmod 600 secrets/tls/server.key
```

Caddy tidak meminta sertifikat Let's Encrypt sendiri; ia memakai dua file di atas.

Firebase, untuk push notification: Firebase Console → Project settings → Service accounts → Generate new private
key, simpan sebagai `secrets/firebase-service-account.json`:

```bash
cp /path/ke/service-account.json secrets/firebase-service-account.json
chmod 600 secrets/firebase-service-account.json
```

`deploy/remote-deploy.sh` berhenti dengan pesan `GAGAL` kalau salah satu file belum ada, atau kalau file Firebase
bukan service account. Project Firebase ini harus sama dengan yang dipasang di aplikasi (bagian B4).

### A5. Build dan jalankan

```bash
bash deploy/remote-deploy.sh
```

Skrip ini: build image, menyalakan database dan Keycloak, menjalankan setup Keycloak (realm, client, cara login
dari `.env`), migrasi database, lalu menyalakan semua container. Build pertama sekitar 5 sampai 10 menit.

Cek:

```bash
docker compose -f compose.std.yaml ps          # semua "running" / "healthy"
curl -s https://<domain>/api/auth/config        # JSON berisi issuer dan cara login
```

### A6. Data awal dan admin pertama

```bash
C="docker compose -f compose.std.yaml"
$C exec app php artisan db:seed --force         # cabang, super admin bawaan, meja helpdesk
```

`db:seed` membuat super admin yang langsung bisa dipakai:

| Email | Password |
|---|---|
| `pegawai1@mizan.account` | `Pegawai1#2026` |

- Login di `https://<domain>`. Setelah login pertama, ganti password-nya di admin (Users → pegawai1 →
  Username & password).
- Setiap `db:seed` mengembalikan password akun ini ke `Pegawai1#2026`
  (`src/database/seeders/AdminAccountSeeder.php`), jadi jangan jalankan `db:seed` lagi setelah password diganti.
- `db:seed` juga menjadikan Hasrul Abdurahman (NIP 219746194, `hasrul@megasyariah.co.id`) super admin. Ubah
  seeder yang sama sebelum seed kalau ini tidak diinginkan.

Setelah itu:

- Data pegawai dari file HR: di admin, menu **Users → Import**, atau dari server:
  `$C cp pegawai.xlsx app:/tmp/pegawai.xlsx && $C exec app php artisan mizan:import-employees /tmp/pegawai.xlsx --apply`
  (tanpa `--apply` hanya menampilkan perubahannya).
- Contoh format file upload (cabang, pegawai, dashboard, race, RM Workstation) ada di folder `templates/`.
- Opsional, super admin tambahan dengan email sendiri: isi `SUPER_ADMIN_EMAIL` di `.env`, jalankan
  `bash deploy/remote-deploy.sh`, lalu `$C exec app php artisan mizan:bootstrap`. Atur password-nya di konsol
  Keycloak (realm **mizan** → Users → akun itu → Credentials).

### A7. Update kode

Salin kode versi baru ke `/opt/mizan` tanpa menimpa `.env` dan `secrets/`, lalu jalankan deploy:

```bash
# dari komputer Anda
rsync -av --exclude .env --exclude secrets/ --exclude backups/ mizan_go_server/ user@server:/opt/mizan/

# di server
cd /opt/mizan && bash deploy/remote-deploy.sh
```

Migrasi database berjalan otomatis. Setelah `.env` diubah, jalankan skrip yang sama supaya Keycloak membaca nilai
barunya.

### A8. Perawatan

```bash
C="docker compose -f compose.std.yaml"
$C logs -f app queue scheduler reverb           # log
$C exec app php artisan tinker                  # konsol Laravel
$C restart app queue scheduler reverb           # restart aplikasi
```

Backup (jadwalkan harian, simpan di luar server):

```bash
mkdir -p backups
$C exec -T db pg_dump -U mizan -d mizan    -Fc > backups/mizan-$(date +%F).dump
$C exec -T db pg_dump -U mizan -d keycloak -Fc > backups/keycloak-$(date +%F).dump
docker run --rm -v mizan-std_storage:/s -v "$PWD/backups":/b alpine tar czf /b/storage-$(date +%F).tgz -C /s .
```

Restore database: `$C exec -T db pg_restore -U mizan -d mizan --clean < backups/mizan-YYYY-MM-DD.dump`.

Simpan juga salinan `.env` dan `secrets/` di tempat aman. Tanpa `APP_KEY` yang sama, foto chat lama tidak bisa
dibuka.

### A9. Menjalankan di laptop (development)

Hanya butuh Docker. Di folder `mizan_go_server`:

```bash
cp .env.example .env          # ganti semua nilai "ganti-..." dengan nilai acak
docker compose up -d --build
docker compose exec app composer install
docker compose exec app cp .env.example .env    # hanya kalau src/.env belum ada
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan storage:link
```

Admin di `http://localhost:8080`, Keycloak di `http://localhost:8180/admin`. Tes:
`docker compose exec app php artisan test`.

---

## B. Aplikasi mobile

### B1. Yang dibutuhkan

| Alat | Versi |
|---|---|
| Flutter | 3.47.x stable (Dart `^3.13.7`) |
| JDK | 17 |
| Android Studio | Terbaru, dengan Android SDK |
| Xcode | Terbaru, hanya di macOS, untuk iOS (minimum iOS 15) |

iOS memakai Swift Package Manager, bukan CocoaPods:

```bash
flutter config --enable-swift-package-manager
flutter doctor -v
```

### B2. Siapkan project

```bash
cd mizan_go_mobile
flutter pub get
flutter analyze
flutter test
```

Semua dependensi diambil dari pub.dev, kecuali fitur jadwal salat yang kodenya sudah ada di
`packages/mizan_prayer` (tidak perlu akses ke registry mana pun).

### B3. Alamat server

Alamat API ditanam saat build. Isi `config/std.json` dengan domain dari bagian A:

```json
{
  "MIZAN_API": "https://mizan.bank.co.id"
}
```

Wajib `https://`, tanpa garis miring di akhir. Coba di emulator atau HP:

```bash
flutter run --dart-define-from-file=config/std.json
```

Untuk server di laptop: `flutter run --dart-define-from-file=config/dev.json` (`http://localhost:8080`; di
emulator Android jalankan dulu `adb reverse tcp:8080 tcp:8080` dan `adb reverse tcp:8180 tcp:8180`).

### B4. Sebelum rilis pertama

| Item | Lokasi | Keterangan |
|---|---|---|
| Application ID / Bundle ID | `android/app/build.gradle.kts`, Xcode | Sekarang `com.mizan.go`. Tidak bisa diganti setelah terbit di store |
| Firebase Android | `android/app/google-services.json` | Dari Firebase Console, project yang sama dengan server (A4) |
| Firebase iOS | `ios/Runner/GoogleService-Info.plist` | Idem; push ke iPhone juga butuh APNs, lihat B4b |
| Keystore Android | `android/key.properties` + file `.jks` | Lihat B4a di bawah |
| Apple Team dan signing | Xcode → Runner → Signing & Capabilities | Pilih Team milik perusahaan. Team ID belum diisi |
| Versi | `pubspec.yaml` (`version: x.y.z+build`) | Naikkan angka build setiap upload |

File Firebase Android dan iOS wajib dipasang sebelum build release, supaya push notification berjalan.

### B4a. Signing Android

Build release masih ditandatangani dengan debug key, dan Play Store menolaknya. Buat upload keystore sekali,
lalu simpan file dan password-nya di vault perusahaan:

```bash
keytool -genkey -v -keystore ~/mizan-upload-keystore.jks -keyalg RSA -keysize 2048 -validity 10000 -alias upload
```

Buat `android/key.properties` (sudah diabaikan git):

```properties
storePassword=<password keystore>
keyPassword=<password key>
keyAlias=upload
storeFile=/path/ke/mizan-upload-keystore.jks
```

Di `android/app/build.gradle.kts`, baca file itu dan pakai untuk release:

```kotlin
import java.util.Properties
import java.io.FileInputStream

val keystoreProperties = Properties().apply {
    rootProject.file("key.properties").takeIf { it.exists() }?.let { load(FileInputStream(it)) }
}

android {
    signingConfigs {
        create("release") {
            keyAlias = keystoreProperties["keyAlias"] as String
            keyPassword = keystoreProperties["keyPassword"] as String
            storeFile = keystoreProperties["storeFile"]?.let { file(it) }
            storePassword = keystoreProperties["storePassword"] as String
        }
    }
    buildTypes {
        release {
            signingConfig = signingConfigs.getByName("release")
        }
    }
}
```

Cek dengan `keytool -printcert -jarfile build/app/outputs/bundle/release/app-release.aab`: sertifikatnya harus
milik keystore tadi, bukan `CN=Android Debug`. Saat upload pertama di Play Console, biarkan **Play App Signing**
aktif.

### B4b. Push ke iPhone (APNs)

Selama APNs belum aktif, iPhone tetap mendapat semua pemberitahuan dengan cara lain:

- aplikasi menanyakan notifikasi yang terlewat ke server setiap dibuka dan di latar belakang;
- aplikasi memasang reminder harian sendiri di iPhone.

Kode aplikasi dan server sudah siap untuk APNs. Yang dibutuhkan hanya akun **Apple Developer Program** milik
perusahaan dan langkah berikut, sekali saja:

1. **Buat APNs key.** Di [developer.apple.com](https://developer.apple.com) → Certificates, Identifiers & Profiles →
   Keys → **+**, centang *Apple Push Notifications service (APNs)*. Unduh file `.p8` (hanya bisa diunduh sekali),
   lalu catat **Key ID** dan **Team ID**. Simpan file itu di vault perusahaan.
2. **Pasang di Firebase.** Firebase Console → Project settings → Cloud Messaging → *Apple app configuration* →
   upload file `.p8` dengan Key ID dan Team ID tadi. Project Firebase harus sama dengan server (A4).
3. **Aktifkan Push Notifications di Xcode.** Runner → Signing & Capabilities → pilih Team perusahaan →
   **+ Capability** → *Push Notifications*. Xcode menambahkan `aps-environment` ke `ios/Runner/Runner.entitlements`.
   *Background Modes → Remote notifications* sudah aktif di `Info.plist`.
4. **Pasang `ios/Runner/GoogleService-Info.plist`** dari Firebase Console (B4), lalu build dan upload versi baru.

Setelah versi itu terpasang, iPhone mendaftarkan token push ke server sendiri, lalu:

- pengecekan notifikasi terlewat berhenti;
- reminder yang dipasang di HP dibatalkan;
- server mengirim notifikasi, chat dan reminder harian sebagai push, sama seperti ke Android.

Reminder hanya berbunyi sampai 30 menit setelah jamnya. HP yang mati lebih lama tidak berbunyi untuk reminder yang
sudah lewat, sama seperti adzan.

`aps-environment` sengaja belum ada di repository: dengan Apple ID pribadi (personal team), build yang memakai
entitlement itu gagal ditandatangani, sehingga build ke iPhone untuk demo tidak bisa dipasang.

### B5. Build release

```bash
# Android, untuk Play Store
flutter build appbundle --release --dart-define-from-file=config/std.json \
  --obfuscate --split-debug-info=build/symbols/android
# hasil: build/app/outputs/bundle/release/app-release.aab

# Android, APK untuk dipasang langsung
flutter build apk --release --dart-define-from-file=config/std.json
# atau: scripts/std.sh apk

# iOS (di macOS)
flutter build ipa --release --dart-define-from-file=config/std.json \
  --obfuscate --split-debug-info=build/symbols/ios
# hasil: build/ios/ipa/*.ipa, upload dengan Transporter atau Xcode Organizer
```

Simpan folder `build/symbols/` per versi; dibutuhkan untuk membaca laporan crash dari build yang di-obfuscate.

---

## C. Akun BOD dan outsource (username dan password)

Untuk orang yang tidak terdaftar di auth-service bank, yaitu direksi (BOD) dan pegawai outsource:

1. Admin web → **Users** → **Add User** (atau edit user yang ada).
2. Bagian **Sign-in**: pilih **Board of directors** atau **Outsource**, isi username (kalau orang itu tidak punya
   email) dan password minimal 8 karakter, lalu simpan. Username tidak bisa diganti setelah disimpan.
3. Di aplikasi, layar login bank menampilkan tautan **Masuk dengan username Mizan**; yang bersangkutan masuk
   dengan username dan password tadi.

Pindah antara BOD dan outsource tidak mengubah password. Memilih **Employee** lagi menghapus password-nya, dan
orang itu kembali masuk lewat bank.

Form password di aplikasi hanya muncul kalau auth-service bank aktif atau `MOBILE_PASSWORD_LOGIN=true`. Tanpa
auth-service bank, akun ini masuk lewat form username + password biasa.

Mencabut akses: edit user → **Remove password**. Password diganti dengan yang acak dan sesinya di HP berakhir.
