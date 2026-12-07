<?php

namespace App\Legal;

use App\Campaigns\RichText;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * The privacy policy, in English and Indonesian, as cleaned HTML from the admin's editor. The app shows it
 * from My Profile and the login screen, and /privacy shows it on the web for the app stores. Until an admin
 * saves one, a draft written from what the app really collects is shown; it needs a legal review.
 */
class PrivacyPolicy
{
    public const KEY = 'privacy_policy';

    /** @return array{en: string, id: string, updated_at: ?Carbon, editor: ?string, draft: bool} */
    public static function get(): array
    {
        $setting = Setting::with('editor:id,name')->find(self::KEY);
        if (! $setting) {
            return ['en' => self::DRAFT_EN, 'id' => self::DRAFT_ID, 'updated_at' => null, 'editor' => null, 'draft' => true];
        }

        return [
            'en' => (string) ($setting->value['en'] ?? ''),
            'id' => (string) ($setting->value['id'] ?? ''),
            'updated_at' => $setting->updated_at,
            'editor' => $setting->editor?->name,
            'draft' => false,
        ];
    }

    public static function save(string $en, string $id, ?User $by): void
    {
        Setting::updateOrCreate(['key' => self::KEY], [
            'value' => ['en' => RichText::clean($en), 'id' => RichText::clean($id)],
            'updated_by' => $by?->id,
        ]);
    }

    /** The text in $lang ("en" or "id"), or the other language when that one is empty. */
    public static function in(string $lang, ?array $policy = null): string
    {
        $policy ??= self::get();
        $other = $lang === 'en' ? 'id' : 'en';

        return $policy[$lang] !== '' ? $policy[$lang] : $policy[$other];
    }

    public const DRAFT_ID = <<<'HTML'
<h1>Kebijakan Privasi MIZAN</h1>
<div>MIZAN adalah aplikasi kerja untuk karyawan. Kebijakan ini menjelaskan data apa yang dipakai aplikasi, untuk apa, dan pilihan yang Anda punya.</div>
<h2>Data yang kami gunakan</h2>
<ul><li><strong>Akun dan profil:</strong> nama, NIP, email kantor, cabang, area, jabatan, dan foto profil yang Anda pasang.</li><li><strong>Agama:</strong> untuk menyalakan adzan dan menampilkan konten yang sesuai. Anda bisa mengubahnya di My Profile.</li><li><strong>Data kerja:</strong> volume penjualan untuk peringkat Race, dan data RM Workstation (nasabah dan portofolio) dari file yang diunggah admin.</li><li><strong>Percakapan:</strong> pesan dan foto yang Anda kirim ke Call Center.</li><li><strong>Lokasi:</strong> hanya saat aplikasi dibuka, untuk mencari kota jadwal sholat. Aplikasi tidak melacak lokasi di latar belakang.</li><li><strong>Perangkat dan notifikasi:</strong> token notifikasi, jenis perangkat, dan versi aplikasi.</li><li><strong>Aktivitas:</strong> Dashboard yang dibuka, jawaban bantuan yang dibaca, dan laporan yang Anda kirim, termasuk screenshot yang Anda lampirkan.</li></ul>
<h2>Face ID dan sidik jari</h2>
<div>Face ID dan sidik jari diperiksa oleh ponsel Anda sendiri. Aplikasi hanya menerima hasil cocok atau tidak; data biometrik tidak pernah dikirim ke server.</div>
<h2>Untuk apa data dipakai</h2>
<ul><li>Menjalankan fitur aplikasi: Dashboard, Race, RM Workstation, jadwal sholat, notifikasi, Help, dan Call Center.</li><li>Menjaga keamanan akun dan aplikasi.</li><li>Statistik internal untuk memperbaiki aplikasi dan konten.</li></ul>
<h2>Siapa yang menerima data</h2>
<div>Data tidak dijual. Data disimpan di server perusahaan dan hanya dilihat oleh petugas yang berwenang. Beberapa layanan pihak ketiga ikut membantu:</div>
<ul><li>Firebase Cloud Messaging (Google) dan Apple Push Notification service untuk mengirim notifikasi.</li><li>Google, jika Anda masuk dengan akun Google.</li><li>MyQuran (Kemenag) menerima nama kota untuk jadwal sholat, tanpa data pribadi Anda.</li></ul>
<h2>Penyimpanan dan keamanan</h2>
<div>Koneksi ke server dienkripsi. Data disimpan selama Anda masih memakai aplikasi atau selama diwajibkan aturan perusahaan, lalu dihapus atau dianonimkan.</div>
<h2>Pilihan Anda</h2>
<ul><li>Lihat dan ubah foto profil serta agama di My Profile.</li><li>Matikan izin lokasi, kamera, atau notifikasi di pengaturan ponsel kapan saja.</li><li>Matikan adzan di My Profile.</li><li>Minta salinan atau perbaikan data lewat admin aplikasi.</li></ul>
<h2>Perubahan kebijakan</h2>
<div>Jika kebijakan ini berubah, tanggal pembaruan di atas ikut berubah dan perubahan penting akan diberitahukan di aplikasi.</div>
<h2>Kontak</h2>
<div>Pertanyaan tentang privasi bisa disampaikan lewat menu Help di aplikasi atau ke admin MIZAN.</div>
HTML;

    public const DRAFT_EN = <<<'HTML'
<h1>MIZAN Privacy Policy</h1>
<div>MIZAN is a work app for employees. This policy explains what data the app uses, what for, and the choices you have.</div>
<h2>Data we use</h2>
<ul><li><strong>Account and profile:</strong> your name, employee number, work email, branch, area, job title, and the profile photo you add.</li><li><strong>Religion:</strong> to turn on the adzan and show content that fits. You can change it in My Profile.</li><li><strong>Work data:</strong> sales volumes for the Race ranking, and RM Workstation data (customers and portfolio) from files the admins upload.</li><li><strong>Conversations:</strong> messages and photos you send to the Call Center.</li><li><strong>Location:</strong> only while the app is open, to find your city for prayer times. The app does not track your location in the background.</li><li><strong>Device and notifications:</strong> a notification token, the kind of device and the app version.</li><li><strong>Activity:</strong> the Dashboards you open, the help answers you read and the reports you send, including any screenshot you attach.</li></ul>
<h2>Face ID and fingerprint</h2>
<div>Face ID and fingerprints are checked by your own phone. The app only learns whether they matched; biometric data is never sent to the server.</div>
<h2>What the data is for</h2>
<ul><li>Running the app's features: Dashboards, Race, RM Workstation, prayer times, notifications, Help and the Call Center.</li><li>Keeping your account and the app secure.</li><li>Internal statistics to improve the app and its content.</li></ul>
<h2>Who receives data</h2>
<div>Your data is not sold. It is stored on the company's servers and seen only by authorized staff. A few third-party services help:</div>
<ul><li>Firebase Cloud Messaging (Google) and the Apple Push Notification service deliver notifications.</li><li>Google, if you sign in with a Google account.</li><li>MyQuran (Kemenag) receives a city name for prayer times, with none of your personal data.</li></ul>
<h2>Storage and security</h2>
<div>Connections to the server are encrypted. Data is kept while you use the app or as long as company rules require, then deleted or anonymized.</div>
<h2>Your choices</h2>
<ul><li>See and change your profile photo and religion in My Profile.</li><li>Turn off location, camera or notification access in your phone's settings at any time.</li><li>Turn off the adzan in My Profile.</li><li>Ask the app's admins for a copy or a correction of your data.</li></ul>
<h2>Changes to this policy</h2>
<div>When this policy changes, the date above changes too, and important changes are announced in the app.</div>
<h2>Contact</h2>
<div>Questions about privacy can go through Help in the app or to the MIZAN admins.</div>
HTML;
}
