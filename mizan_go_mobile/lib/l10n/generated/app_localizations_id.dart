// ignore: unused_import
import 'package:intl/intl.dart' as intl;

import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Indonesian (`id`).
class AppLocalizationsId extends AppLocalizations {
  AppLocalizationsId([String locale = 'id']) : super(locale);

  @override
  String get languageName => 'Bahasa Indonesia';

  @override
  String get languageTitle => 'Bahasa';

  @override
  String get languageFollowDevice => 'Ikuti bahasa HP';

  @override
  String get commonCancel => 'Batal';

  @override
  String get commonTryAgain => 'Coba lagi';

  @override
  String get commonNotNow => 'Nanti saja';

  @override
  String get commonLater => 'Nanti';

  @override
  String get commonSignOut => 'Keluar';

  @override
  String get navHome => 'Home';

  @override
  String get navDashboard => 'Dashboard';

  @override
  String get navRace => 'Race';

  @override
  String get navCallCenter => 'Call Center';

  @override
  String get navProfile => 'My Profile';

  @override
  String navBadgeNew(String label, int count) {
    return '$label, $count baru';
  }

  @override
  String get biometricFaceUnlock => 'buka dengan wajah';

  @override
  String get biometricFingerprint => 'sidik jari';

  @override
  String get biometricOther => 'biometrik';

  @override
  String get biometricReason => 'Masuk ke MIZAN';

  @override
  String biometricOfferTitle(String method) {
    return 'Masuk dengan $method?';
  }

  @override
  String biometricOfferBody(String method) {
    return 'Lain kali, ketuk tombol masuk lalu pakai $method, tidak perlu mengetik kata sandi. Kata sandi tetap bisa dipakai.';
  }

  @override
  String biometricUse(String method) {
    return 'Pakai $method';
  }

  @override
  String get loginNeedHelp => 'Butuh bantuan? Tanya admin kamu';

  @override
  String get loginWelcomeBack => 'Selamat datang kembali';

  @override
  String loginWelcomeBackName(String name) {
    return 'Selamat datang kembali, $name';
  }

  @override
  String loginTapToUseBiometric(String method) {
    return 'Ketuk tombol di bawah untuk masuk dengan $method.';
  }

  @override
  String loginWithBiometric(String method) {
    return 'Masuk dengan $method';
  }

  @override
  String get loginUsePassword => 'Pakai kata sandi saja';

  @override
  String get loginOtherWay => 'Masuk dengan cara lain';

  @override
  String get loginUsername => 'Username';

  @override
  String get loginUsernameHint => 'Masukkan username';

  @override
  String get loginUsernameMissing => 'Masukkan username kamu.';

  @override
  String get loginPassword => 'Kata sandi';

  @override
  String get loginPasswordHint => 'Masukkan kata sandi';

  @override
  String get loginPasswordMissing => 'Masukkan kata sandi kamu.';

  @override
  String get loginShowPassword => 'Tampilkan kata sandi';

  @override
  String get loginHidePassword => 'Sembunyikan kata sandi';

  @override
  String get loginButton => 'Masuk';

  @override
  String loginContinueWith(String provider) {
    return 'Lanjut dengan $provider';
  }

  @override
  String loginSheetTitle(String provider) {
    return 'Masuk dengan akun $provider';
  }

  @override
  String get loginWithPassword => 'Masuk dengan username dan password';

  @override
  String loginWithPortal(String provider) {
    return 'Masuk lewat Portal $provider';
  }

  @override
  String get loginToday => 'HARI INI';

  @override
  String get loginHijri => 'HIJRIAH';

  @override
  String get loginMorning => 'Selamat\npagi.';

  @override
  String get loginAfternoon => 'Selamat\nsiang.';

  @override
  String get loginDusk => 'Selamat\nsore.';

  @override
  String get loginNight => 'Selamat\nmalam.';

  @override
  String get loginHello => 'Halo\nsemua.';

  @override
  String get loginMorningMonday =>
      'Minggu baru. Jadikan setiap penjualan berarti.';

  @override
  String get loginMorningMessage =>
      'Awal yang segar. Jadikan setiap penjualan berarti.';

  @override
  String get loginNoonMessage => 'Sudah setengah jalan. Jaga ritmenya.';

  @override
  String get loginDuskMessage => 'Tutup hari ini dengan kuat.';

  @override
  String get loginNightMessage =>
      'Terima kasih untuk kerja hari ini. Selamat istirahat.';

  @override
  String get loginPlainMessage => 'Jadikan setiap penjualan berarti.';

  @override
  String get loginBannerRamadan => 'Ramadan: jadwal salat di Home';

  @override
  String get loginBannerRace => 'Race season: rebut posisi Top Champions';

  @override
  String get loginBannerDashboard => 'Laporan Dashboard, rapi per kategori';

  @override
  String get loginBannerChat => 'Butuh bantuan? Chat dengan Call Center';

  @override
  String get authWrongPassword => 'Username atau kata sandi salah.';

  @override
  String get authPasswordLoginOff =>
      'Login dengan kata sandi dimatikan di server (MOBILE_PASSWORD_LOGIN).';

  @override
  String get authNotRegistered => 'Akun ini belum terdaftar di MIZAN.';

  @override
  String authFailed(int status) {
    return 'Gagal masuk ($status).';
  }

  @override
  String get authWrongNip => 'NIP atau kata sandi salah.';

  @override
  String get authWrongCode =>
      'Kode authenticator salah atau sudah kedaluwarsa. Pakai kode yang terbaru.';

  @override
  String get authBankLocked =>
      'Terlalu banyak percobaan salah. Akun kamu dikunci selama 30 menit.';

  @override
  String get authBankNoAccess =>
      'Akun kamu belum punya akses ke MIZAN. Hubungi tim IT.';

  @override
  String get authNotEmployee =>
      'NIP kamu belum ada di data pegawai MIZAN. Hubungi admin.';

  @override
  String get authDeactivated => 'Akun kamu dinonaktifkan. Hubungi admin.';

  @override
  String get authBankUnavailable =>
      'Layanan login Mega Syariah tidak bisa dihubungi. Coba lagi.';

  @override
  String get loginNip => 'NIP';

  @override
  String get loginNipHint => 'NIP kamu, boleh dengan atau tanpa titik';

  @override
  String get loginNipMissing => 'Masukkan NIP kamu.';

  @override
  String get loginCode => 'Kode authenticator';

  @override
  String get loginCodeHint => '6 digit dari aplikasi authenticator';

  @override
  String get loginCodeMissing => 'Masukkan kode dari aplikasi authenticator.';

  @override
  String get authUseAccount =>
      'Akun ini masuk dengan username dan kata sandi MIZAN.';

  @override
  String get loginNipOrUsername => 'NIP atau username';

  @override
  String get loginNipOrUsernameHint =>
      'NIP kamu, atau username MIZAN dari admin';

  @override
  String get loginNipOrUsernameMissing => 'Masukkan NIP atau username kamu.';

  @override
  String authServerUnreachable(String url) {
    return 'Server di $url tidak bisa dihubungi.';
  }

  @override
  String get authPageNotOpened => 'Halaman masuk tidak bisa dibuka. Coba lagi.';

  @override
  String get authNotVerified =>
      'Proses masuk tidak bisa diverifikasi. Coba lagi.';

  @override
  String get authSessionEnded =>
      'Sesi kamu sudah berakhir. Silakan masuk lagi.';

  @override
  String get signupWaitingTitle => 'Menunggu persetujuan';

  @override
  String get signupTitle => 'Lengkapi profil kamu';

  @override
  String get signupThanks => 'Terima kasih!';

  @override
  String signupThanksName(String name) {
    return 'Terima kasih, $name!';
  }

  @override
  String get signupWaitingMatched =>
      'Data kamu ditemukan di data karyawan. Admin akan mengonfirmasi, dan kamu dapat notifikasi saat akun siap. Sampai saat itu aplikasi tetap terkunci.';

  @override
  String get signupWaitingSent =>
      'Profil kamu sudah terkirim. Admin akan memeriksanya, dan kamu dapat notifikasi saat akun disetujui. Sampai saat itu aplikasi tetap terkunci.';

  @override
  String get signupCheckAgain => 'Cek lagi';

  @override
  String get signupEdit => 'Ubah profil saya';

  @override
  String get signupFormNotLoaded =>
      'Formulir tidak bisa dimuat. Periksa koneksi lalu coba lagi.';

  @override
  String get signupBranch => 'Cabang';

  @override
  String get signupBranchSearch => 'Cari nama atau kode cabang';

  @override
  String get signupBranchHelp => 'Wajib diisi jika tidak punya NIP';

  @override
  String get signupChoose => 'Pilih';

  @override
  String get signupNameMissing => 'Masukkan nama lengkap kamu.';

  @override
  String get signupBranchMissing => 'Pilih cabang kamu, atau isi NIP.';

  @override
  String get signupOffline =>
      'Kamu sedang offline. Coba lagi setelah terhubung.';

  @override
  String signupNotSent(int status) {
    return 'Profil tidak bisa dikirim ($status). Coba lagi.';
  }

  @override
  String get signupRejected => 'Pendaftaran kamu tidak disetujui';

  @override
  String get signupRejectedFix => 'Perbaiki profil lalu kirim lagi.';

  @override
  String get signupIntro =>
      'Ini pertama kalinya kamu masuk dengan Google. Isi NIP dan nama sesuai data karyawan, atau jika tidak punya NIP, isi nama dan cabang. Admin akan memeriksanya sebelum kamu bisa memakai MIZAN.';

  @override
  String get signupNip => 'NIP';

  @override
  String get signupNipHelp =>
      'Sesuai kartu karyawan, boleh dengan atau tanpa titik';

  @override
  String get signupFullName => 'Nama lengkap';

  @override
  String get signupJobTitle => 'Jabatan (opsional)';

  @override
  String get signupJobTitleHelp =>
      'Hanya perlu jika kamu belum ada di data karyawan';

  @override
  String get signupSalesCode => 'Kode sales (opsional)';

  @override
  String get signupSalesCodeHelp =>
      'Jika punya: dipakai untuk Race, RM Workstation, dan nasabah kamu.';

  @override
  String get signupSend => 'Kirim untuk disetujui';

  @override
  String get lockUpdateTitle => 'Perlu update';

  @override
  String get lockMaintenanceTitle => 'Sedang maintenance';

  @override
  String get lockUpdateMessage =>
      'Versi MIZAN yang lebih baru dibutuhkan untuk melanjutkan.';

  @override
  String get lockMaintenanceMessage =>
      'MIZAN sedang kami perbaiki. Coba lagi nanti.';

  @override
  String get lockMaintenanceHeadline => 'Segera\nkembali.';

  @override
  String get lockUpdateHeadline => 'Waktunya\nupdate.';

  @override
  String get lockBackAroundLabel => 'KEMBALI SEKITAR';

  @override
  String get lockYourVersion => 'VERSI KAMU';

  @override
  String get lockNeededVersion => 'DIBUTUHKAN';

  @override
  String lockNeededValue(String version) {
    return '$version atau lebih baru';
  }

  @override
  String get lockOlderVersion => 'versi lama';

  @override
  String get lockUpdateNow => 'Update sekarang';

  @override
  String get lockAlreadyUpdated => 'Saya sudah update';

  @override
  String updateOfferTitle(String version) {
    return 'MIZAN $version sudah tersedia';
  }

  @override
  String get updateOfferMessage => 'Update untuk fitur dan perbaikan terbaru.';

  @override
  String get updateOfferButton => 'Update';

  @override
  String get commonOpen => 'Buka';

  @override
  String get commonSave => 'Simpan';

  @override
  String get commonNoData => 'Belum ada data';

  @override
  String commonRankOf(String total) {
    return 'dari $total';
  }

  @override
  String get homeGoodMorning => 'Selamat pagi';

  @override
  String get homeGoodAfternoon => 'Selamat siang';

  @override
  String get homeGoodEvening => 'Selamat sore';

  @override
  String get homeGoodNight => 'Selamat malam';

  @override
  String homeGreetingName(String greeting, String name) {
    return '$greeting, $name';
  }

  @override
  String get homeNotifications => 'Notifikasi';

  @override
  String homeNotificationsUnread(int count) {
    return 'Notifikasi, $count belum dibaca';
  }

  @override
  String get homeRaceToday => 'Race kamu hari ini';

  @override
  String get homeHelp => 'Bantuan';

  @override
  String get homeMaintenance => 'Maintenance Dashboard';

  @override
  String get homeDashboards => 'Dashboard';

  @override
  String get homeSeeAll => 'Lihat semua';

  @override
  String get homeRaceNotLoaded => 'Race tidak bisa dimuat.';

  @override
  String get homeNotRanked => 'Kamu belum masuk peringkat ini.';

  @override
  String homeLeading(String name) {
    return 'Teratas: $name';
  }

  @override
  String get homeYouLead => 'Kamu teratas. Pertahankan!';

  @override
  String get homeNeedHelp => 'Butuh bantuan?';

  @override
  String get homeNeedHelpBody => 'Cari jawaban, atau hubungi Call Center.';

  @override
  String homeNewReplies(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count balasan baru',
    );
    return '$_temp0';
  }

  @override
  String get homeDashboardsLive => 'Semua Dashboard kamu sudah tayang';

  @override
  String homeDashboardsWaiting(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count Dashboard menunggu dicek',
    );
    return '$_temp0';
  }

  @override
  String homeNextTakedown(String time) {
    return 'Takedown berikutnya $time';
  }

  @override
  String get homeHiddenUntilFinish =>
      'Disembunyikan dari pengguna sampai kamu ketuk Selesai';

  @override
  String get profileHelp => 'Bantuan';

  @override
  String get profileReligion => 'Agama';

  @override
  String get profileNotSet => 'Belum diisi';

  @override
  String get profileAdzan => 'Adzan';

  @override
  String get profileAdzanBody => 'Putar adzan di lima waktu salat';

  @override
  String get profilePhotoUpdated => 'Foto sudah diperbarui.';

  @override
  String get profilePhotoFailed => 'Foto tidak bisa diperbarui. Coba lagi.';

  @override
  String get profileTooManyChanges =>
      'Terlalu banyak perubahan. Coba lagi nanti.';

  @override
  String get profileOffline => 'Server tidak bisa dihubungi.';

  @override
  String get profileSignOutTitle => 'Keluar?';

  @override
  String get profileSignOutBody => 'Kamu perlu masuk lagi untuk memakai MIZAN.';

  @override
  String get profileViewPhoto => 'Lihat foto';

  @override
  String get profileAddPhoto => 'Tambah foto';

  @override
  String get profileChangePhoto => 'Ganti foto';

  @override
  String get profilePhotoTitle => 'Foto profil';

  @override
  String get profilePhotoNotLoaded => 'Foto tidak bisa dimuat.';

  @override
  String profileAsOfMonth(String month, int year) {
    return 'Per $month $year';
  }

  @override
  String profileAsOfDate(String date) {
    return 'Per $date';
  }

  @override
  String get profilePortfolioNotLoaded => 'Portofolio kamu tidak bisa dimuat.';

  @override
  String profileAcquiredThrough(int year, String month) {
    return 'Akuisisi $year sampai $month';
  }

  @override
  String profileBalanceAtEnd(String month) {
    return 'Saldo akhir $month';
  }

  @override
  String profileNothingAcquired(String month) {
    return 'Tidak ada akuisisi di $month';
  }

  @override
  String profileAcquiredIn(String amount, String month) {
    return '+$amount di $month';
  }

  @override
  String profileSameAs(String month) {
    return 'Sama dengan $month';
  }

  @override
  String profileVersus(String change, String month) {
    return '$change vs $month';
  }

  @override
  String profileRankIn(String role) {
    return 'Peringkat $role';
  }

  @override
  String get profileRankOverall => 'Peringkat keseluruhan';

  @override
  String profileRunningTotal(int year) {
    return 'Total berjalan sejak Januari $year, sama seperti Race season. Ketuk bulan untuk melihat nilainya.';
  }

  @override
  String get profileMonthEnd =>
      'Saldo akhir bulan, 12 bulan terakhir. Ketuk bulan untuk melihat nilainya.';

  @override
  String get profileBestMonth => 'Bulan terbaik';

  @override
  String get profileHighest => 'Performa tertinggi';

  @override
  String get profileNoPortfolio => 'Belum ada portofolio';

  @override
  String get profileNoPortfolioYet =>
      'Angka kamu muncul di sini setelah data Race memuat kode sales kamu.';

  @override
  String get profileNoSalesCode =>
      'Minta admin menambahkan kode sales kamu untuk melihat portofolio.';

  @override
  String get profileEmail => 'Email';

  @override
  String get profileSalesCode => 'Kode sales';

  @override
  String get profileJobTitle => 'Jabatan';

  @override
  String get profileDivision => 'Divisi';

  @override
  String get profileBranch => 'Cabang';

  @override
  String get profileArea => 'Area';

  @override
  String profileTotalOf(String category) {
    return 'Total $category';
  }

  @override
  String profileChartLabel(int count, String summary) {
    return 'Grafik $count bulan terakhir. $summary.';
  }

  @override
  String profileChartRange(String from, String to) {
    return 'Dari $from sampai $to';
  }

  @override
  String get workstationTotal => 'Total';

  @override
  String get workstationTapToWiden =>
      'Ketuk kolom bertanda » untuk melihat isinya penuh.';

  @override
  String get workstationSwipe =>
      'Geser tabel untuk melihat semua kolom; ketuk « untuk mengecilkan kolom.';

  @override
  String get scrollMoreLeft => 'Masih ada di kiri';

  @override
  String get scrollMoreRight => 'Masih ada di kanan';

  @override
  String missedMore(int count) {
    return '$count notifikasi lainnya';
  }

  @override
  String get religionTitle => 'Agama kamu';

  @override
  String get religionBody =>
      'MIZAN memakai ini untuk fitur seperti adzan di waktu salat.';

  @override
  String get religionNotSaved => 'Tidak bisa disimpan. Coba lagi.';

  @override
  String get religionNotLoaded =>
      'Daftar tidak bisa dimuat. Periksa koneksi lalu coba lagi.';

  @override
  String get dashOther => 'Lainnya';

  @override
  String get dashReasonDataWrong => 'Datanya terlihat salah';

  @override
  String get dashReasonNotLoading => 'Tidak mau terbuka';

  @override
  String get dashReasonFilter => 'Filter tidak sesuai untuk saya';

  @override
  String get dashReasonOther => 'Lainnya';

  @override
  String get dashBubbleStart => 'Yuk cek laporanmu!';

  @override
  String get dashBubbleKeepGoing => 'Lanjut terus!';

  @override
  String get dashBubbleNice => 'Mantap!';

  @override
  String get dashEveryCategory => 'Itu semua kategori';

  @override
  String get dashLastOpened => 'Terakhir dibuka';

  @override
  String dashSearchNoMatch(String query) {
    return 'Tidak ada Dashboard yang cocok dengan \"$query\".';
  }

  @override
  String get dashDidYouMean => 'Maksud kamu ';

  @override
  String dashAllIn(String category) {
    return 'Semua di $category';
  }

  @override
  String dashSeeAllResults(int count, String query) {
    return 'Lihat semua $count hasil untuk \"$query\"';
  }

  @override
  String get dashRecentlyViewed => 'Baru dilihat';

  @override
  String get dashCategories => 'Kategori';

  @override
  String get dashSearchHint =>
      'Ketik nama Dashboard, kategori, atau kata dari deskripsinya.';

  @override
  String get dashSearch => 'Cari Dashboard';

  @override
  String get dashReportNotOpened => 'Laporan tidak bisa dibuka.';

  @override
  String get dashFilterFailed => 'Filter tidak bisa diterapkan.';

  @override
  String get dashReportSent =>
      'Terima kasih. Laporan kamu sudah dikirim ke admin.';

  @override
  String get dashReportProblem => 'Laporkan masalah';

  @override
  String get dashFilterAll => 'Semua';

  @override
  String dashFilterSearch(String filter) {
    return 'Cari $filter';
  }

  @override
  String get dashHiddenUntilFinished =>
      'Disembunyikan dari pengguna sampai selesai dicek.';

  @override
  String get dashHiddenCheckFinish =>
      'Disembunyikan dari pengguna. Cek dulu, lalu ketuk Selesai.';

  @override
  String get dashBeingUpdated =>
      'Dashboard ini sedang diupdate. Angkanya bisa berubah sebentar lagi.';

  @override
  String get dashUpdated => 'Dashboard ini sudah diupdate.';

  @override
  String get dashReload => 'Muat ulang';

  @override
  String get maintFinish => 'Selesai';

  @override
  String get dashReportTooMany =>
      'Kamu sudah mengirim beberapa laporan. Coba lagi nanti.';

  @override
  String get dashReportFailed =>
      'Laporan tidak bisa dikirim. Periksa koneksi lalu coba lagi.';

  @override
  String get dashReportWhat => 'Apa yang kamu lihat? (opsional)';

  @override
  String get dashAddScreenshot => 'Tambah screenshot';

  @override
  String get dashSending => 'Mengirim…';

  @override
  String get dashSendReport => 'Kirim laporan';

  @override
  String get dashScreenshot => 'Screenshot';

  @override
  String get dashScreenshotAttached => 'Screenshot terlampir';

  @override
  String get dashRemoveScreenshot => 'Hapus screenshot';

  @override
  String get dashNotLoaded => 'Dashboard tidak bisa dimuat.';

  @override
  String dashNoResults(String query) {
    return 'Tidak ada hasil untuk \"$query\"';
  }

  @override
  String dashResults(int count, String query) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count hasil untuk \"$query\"',
    );
    return '$_temp0';
  }

  @override
  String get dashClear => 'Hapus';

  @override
  String dashTryHint(String hint) {
    return 'Coba \"$hint\", atau kata lain dari judulnya.';
  }

  @override
  String get dashTryAnother => 'Coba kata lain dari judul atau kategori.';

  @override
  String get dashShowAll => 'Tampilkan semua';

  @override
  String get dashLoading => 'Memuat Dashboard';

  @override
  String get dashCategoriesHint => 'Ketuk salah satu untuk melihat laporannya';

  @override
  String get dashMoreCategories => 'Kategori lainnya';

  @override
  String dashContinueTitle(String title) {
    return 'Lanjutkan yang terakhir dibuka: $title';
  }

  @override
  String get dashContinue => 'Lanjutkan yang terakhir dibuka';

  @override
  String get dashEmpty => 'Belum ada Dashboard';

  @override
  String get dashEmptyBody =>
      'Laporan yang dibagikan admin akan muncul di sini.';

  @override
  String get dashUnavailable => 'Maaf, Dashboard ini belum tersedia';

  @override
  String get dashUnavailableBody =>
      'Sedang dicek sebelum dibuka hari ini. Coba lagi sebentar lagi.';

  @override
  String get dashPreparing => 'Disiapkan';

  @override
  String get dashBeingPrepared => 'Sedang disiapkan';

  @override
  String get dashCategoryEmpty => 'Kategori ini sudah tidak punya laporan.';

  @override
  String get maintNotSaved => 'Tidak bisa disimpan. Periksa koneksi.';

  @override
  String maintIsLive(String title) {
    return '\"$title\" sudah tayang untuk pengguna.';
  }

  @override
  String maintFinishAllTitle(int count) {
    return 'Selesaikan semua $count Dashboard?';
  }

  @override
  String get maintFinishAllBody =>
      'Pengguna langsung bisa melihatnya lagi. Lakukan ini hanya setelah kamu mengecek semuanya.';

  @override
  String get maintFinishAll => 'Selesaikan semua';

  @override
  String get maintAllLive =>
      'Semua Dashboard kamu sudah tayang untuk pengguna.';

  @override
  String maintIsHidden(String title) {
    return '\"$title\" disembunyikan sampai kamu ketuk Selesai.';
  }

  @override
  String get maintNoneAssigned =>
      'Belum ada Dashboard yang ditugaskan ke kamu.';

  @override
  String maintFinishAllCount(int count) {
    return 'Selesaikan semua ($count)';
  }

  @override
  String get maintDailyTakedown => 'Diturunkan setiap hari pukul 06:00 WIB.';

  @override
  String maintNextTakedown(String time) {
    return 'Takedown berikutnya $time.';
  }

  @override
  String get maintHidden => 'Disembunyikan dari pengguna';

  @override
  String maintHiddenSince(String time) {
    return 'Disembunyikan dari pengguna sejak $time';
  }

  @override
  String get maintLive => 'Tayang untuk pengguna';

  @override
  String get maintCheck => 'Cek';

  @override
  String get maintTakeDown => 'Turunkan';

  @override
  String maintTakeDownTitle(String title) {
    return 'Turunkan \"$title\"?';
  }

  @override
  String get maintTakeDownBody =>
      'Pengguna akan melihat \"belum tersedia\" sampai semua maintainer ketuk Selesai.';

  @override
  String get maintReason => 'Alasan (opsional)';

  @override
  String get maintReasonHint => 'mis. Data belum diperbarui';

  @override
  String homeWaitingOthers(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count Dashboard menunggu maintainer lain',
    );
    return '$_temp0';
  }

  @override
  String get homeWaitingOthersHint =>
      'Bagian kamu sudah dicek. Tampil lagi setelah yang lain ketuk Selesai.';

  @override
  String get maintReports => 'Laporan masuk';

  @override
  String maintReportFrom(String name, String time) {
    return 'Dari $name · $time';
  }

  @override
  String get maintReportWaiting =>
      'Sedang diturunkan. Laporan ini selesai saat Dashboard tampil lagi untuk pengguna.';

  @override
  String maintReportClosed(String name) {
    return 'Laporan ditutup. $name sudah dikabari.';
  }

  @override
  String get chatBoxOpen => 'Terbuka';

  @override
  String chatAnsweringAs(String name) {
    return 'Karyawan melihat kamu sebagai $name.';
  }

  @override
  String get homeChatsAnswered => 'Tidak ada chat yang belum dibaca';

  @override
  String homeChatsUnread(int count) {
    return '$count chat menunggu balasan kamu';
  }

  @override
  String homeChatsOpen(int count) {
    return '$count terbuka';
  }

  @override
  String get homeNoReports => 'Tidak ada laporan terbuka';

  @override
  String get homeReportsHelpdesk =>
      'Sebagai helpdesk, kamu menerima semua laporan Dashboard.';

  @override
  String get maintFollowUp => 'Tindak lanjut';

  @override
  String maintFollowUpTitle(String name) {
    return 'Tindak lanjut untuk $name';
  }

  @override
  String get maintFollowUpHint => 'Apa yang sudah atau akan dilakukan';

  @override
  String get maintFollowUpSend => 'Kirim';

  @override
  String maintFollowUpSent(String name) {
    return 'Terkirim. $name sudah dikabari.';
  }

  @override
  String get maintFinishReport => 'Selesai';

  @override
  String get maintFinishReportTitle => 'Selesaikan laporan ini?';

  @override
  String maintFinishReportBody(String name) {
    return '$name akan dikabari laporannya sudah selesai.';
  }

  @override
  String get maintFinishNote => 'Pesan untuk pelapor (opsional)';

  @override
  String get maintReplyYou => 'Kamu';

  @override
  String get maintCantOpen => 'Kamu tidak bisa membuka Dashboard ini.';

  @override
  String maintReportTakenDown(String title) {
    return '\"$title\" disembunyikan. Laporan selesai saat tampil lagi.';
  }

  @override
  String maintCheckedWaiting(String title, String names) {
    return 'Tercatat. \"$title\" tampil lagi setelah $names juga ketuk Selesai.';
  }

  @override
  String maintYouChecked(String names) {
    return 'Kamu sudah cek · menunggu $names';
  }

  @override
  String get maintAllChecked =>
      'Tercatat. Dashboard bersama tampil lagi setelah maintainer lainnya juga ketuk Selesai.';

  @override
  String get maintReportPhoto => 'Screenshot dari pelapor';

  @override
  String homeReportsNew(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count laporan masuk',
    );
    return '$_temp0';
  }

  @override
  String get linkOpenTitle => 'Buka link ini?';

  @override
  String get linkOpenBody => 'Link ini dibuka di luar MIZAN.';

  @override
  String get linkNotOpened => 'Link tidak bisa dibuka.';

  @override
  String get channelGeneral => 'Campaign, kabar Race, dan berita lainnya';

  @override
  String get channelChat => 'Pesan chat baru';

  @override
  String get channelAdzan => 'Adzan di setiap waktu salat';

  @override
  String get animationUnavailable => 'Animasi tidak tersedia';

  @override
  String get listNotLoaded => 'Daftar tidak bisa dimuat.';

  @override
  String get listNoMatches => 'Tidak ada yang cocok.';

  @override
  String get photoTake => 'Ambil foto';

  @override
  String get photoGallery => 'Pilih dari galeri';

  @override
  String get photoCameraDenied =>
      'Kamera tidak bisa dibuka. Periksa izin kamera.';

  @override
  String get photoLibraryDenied =>
      'Foto kamu tidak bisa dibuka. Periksa izin foto.';

  @override
  String get photoWrongType =>
      'Hanya foto JPEG, PNG, atau WebP yang bisa dikirim.';

  @override
  String get photoTooLarge => 'Foto ini terlalu besar.';

  @override
  String get photoUnusable => 'Foto ini tidak bisa dipakai. Coba foto lain.';

  @override
  String get photoAdjust => 'Atur foto';

  @override
  String get photoAdjustHint => 'Geser untuk memindah, cubit untuk zoom';

  @override
  String get photoUse => 'Pakai foto';

  @override
  String get photoNotOpened => 'Foto ini tidak bisa dibuka.';

  @override
  String get lockStoreNotOpened => 'Store tidak bisa dibuka.';

  @override
  String get commonLoading => 'Memuat…';

  @override
  String get chatStatusWaiting => 'Menunggu';

  @override
  String get chatStatusActive => 'Ditangani';

  @override
  String get chatStatusClosed => 'Ditutup';

  @override
  String get chatSystem => 'Sistem';

  @override
  String chatLogOpened(String who) {
    return '$who memulai chat';
  }

  @override
  String chatLogClaimed(String who) {
    return '$who mengambil chat';
  }

  @override
  String chatLogTransferRequested(String who, String agent) {
    return '$who menawarkan transfer ke $agent';
  }

  @override
  String chatLogTransferAccepted(String who, String agent) {
    return '$who menerima transfer dari $agent';
  }

  @override
  String chatLogTransferDeclined(String who) {
    return '$who menolak transfer';
  }

  @override
  String chatLogTransferExpired(String agent) {
    return 'Transfer ke $agent tidak dijawab';
  }

  @override
  String chatLogTransferCancelled(String agent) {
    return 'Transfer ke $agent dibatalkan';
  }

  @override
  String chatLogReleased(String who) {
    return '$who mengembalikannya ke antrean';
  }

  @override
  String chatLogClosed(String who) {
    return '$who menutup chat';
  }

  @override
  String chatLogReopened(String who) {
    return '$who membuka lagi chat';
  }

  @override
  String chatLogReassigned(String who, String agent) {
    return '$who menugaskan chat ke $agent';
  }

  @override
  String get chatBoxClosed => 'Ditutup';

  @override
  String chatError(String status) {
    return 'Terjadi kesalahan ($status).';
  }

  @override
  String get chatHistory => 'Riwayat penanganan';

  @override
  String get chatNoHistory => 'Belum ada riwayat.';

  @override
  String get chatConnecting => 'Menghubungkan…';

  @override
  String get chatNoneMine => 'Kamu sedang tidak menangani chat.';

  @override
  String get chatNoneClosed => 'Belum ada chat yang ditutup.';

  @override
  String get chatDoneTitle => 'Tandai selesai?';

  @override
  String get chatCloseTitle => 'Tutup chat ini?';

  @override
  String get chatDoneBody =>
      'Kalau masih ada pertanyaan, kirim pesan lagi untuk membukanya kembali.';

  @override
  String get chatCloseBody =>
      'Penanya bisa membukanya kembali dengan mengirim pesan.';

  @override
  String get chatMarkDone => 'Tandai selesai';

  @override
  String get chatClose => 'Tutup';

  @override
  String get chatClosed => 'Chat ditutup.';

  @override
  String get chatSendAgain => 'Kirim ulang';

  @override
  String get chatDelete => 'Hapus pesan';

  @override
  String get chatTitle => 'Chat';

  @override
  String get chatFirstMessage => 'Pesan pertama kamu masuk ke antrean';

  @override
  String get chatCloseMenu => 'Tutup chat';

  @override
  String chatFromHelpBot(String question) {
    return 'Dari bot bantuan: $question. Jawabannya belum membantu.';
  }

  @override
  String get chatIsClosed => 'Chat ini sudah ditutup.';

  @override
  String chatAfterHelp(String question) {
    return 'Kamu sudah membaca \"$question\". Ceritakan apa yang masih belum beres, agen akan membalas di sini.';
  }

  @override
  String get chatWriteQuestion =>
      'Tulis pertanyaan kamu. Agen akan membalas di sini.';

  @override
  String get chatToday => 'Hari ini';

  @override
  String get chatYesterday => 'Kemarin';

  @override
  String get chatSendPhoto => 'Kirim foto';

  @override
  String get chatCaption => 'Tambah keterangan…';

  @override
  String get chatSend => 'Kirim';

  @override
  String chatYou(String text) {
    return 'Kamu: $text';
  }

  @override
  String get chatInternalNote => 'Catatan internal';

  @override
  String chatInternalNoteBy(String name) {
    return 'Catatan internal · $name';
  }

  @override
  String get chatNotSent => 'Belum terkirim. Ketuk untuk pilihan.';

  @override
  String chatNotSentBecause(String reason) {
    return 'Belum terkirim: $reason';
  }

  @override
  String get chatPhoto => 'Foto';

  @override
  String get chatLoadAgain => 'Muat ulang';

  @override
  String get chatPhotoNotLoaded => 'Foto ini tidak bisa dimuat.';

  @override
  String get chatTickSending => 'Mengirim';

  @override
  String get chatTickFailed => 'Gagal';

  @override
  String get chatTickRead => 'Dibaca';

  @override
  String get chatTickDelivered => 'Diterima';

  @override
  String get chatTickSent => 'Terkirim';

  @override
  String get chatSendAPhoto => 'Kirim foto';

  @override
  String get chatWriteNote => 'Tulis catatan internal…';

  @override
  String get chatWriteMessage => 'Tulis pesan…';

  @override
  String get chatSaveNote => 'Simpan catatan';

  @override
  String get chatReply => 'Balas';

  @override
  String get helpMainMenu => 'Menu utama';

  @override
  String get helpYesThanks => 'Ya, terima kasih';

  @override
  String get helpNo => 'Belum';

  @override
  String get helpAnotherQuestion => 'Pertanyaan lain';

  @override
  String get helpTheCallCenter => 'Call Center';

  @override
  String get helpSearch => 'Cari';

  @override
  String get helpTypeQuestion => 'Ketik pertanyaanmu…';

  @override
  String get helpBackToAnswers => 'Kembali ke jawaban';

  @override
  String helpWriteTo(String desk) {
    return 'Tulis ke $desk';
  }

  @override
  String get helpDone => 'Selesai';

  @override
  String get helpOtherTopic => 'Pilih topik lain';

  @override
  String helpEscalate(String desk) {
    return 'Maaf belum membantu. Aku hubungkan ke $desk, ya. Ceritakan masalahmu, agen kami akan membalas.';
  }

  @override
  String get helpGlad => 'Senang bisa membantu. Ada lagi?';

  @override
  String get helpDidItAnswer => 'Apakah ini menjawab pertanyaanmu?';

  @override
  String get helpMightBe => 'Mungkin ini yang kamu cari:';

  @override
  String get helpAnswersAgain => 'Ini jawaban tadi:';

  @override
  String get helpNotFound =>
      'Aku belum menemukannya. Coba kata lain, atau lihat salah satu topik.';

  @override
  String helpCommonQuestions(String topic) {
    return 'Pertanyaan umum tentang $topic:';
  }

  @override
  String helpGreeting(String name) {
    return 'Halo $name! Perlu bantuan apa? Pilih topik atau ketik pertanyaanmu di bawah.';
  }

  @override
  String helpNoTopics(String name) {
    return 'Halo $name! Belum ada topik bantuan untukmu.';
  }

  @override
  String get helpWhatElse => 'Ada lagi yang bisa dibantu?';

  @override
  String get helpThere => 'kamu';

  @override
  String get helpNotLoaded => 'Bantuan tidak bisa dimuat.';

  @override
  String get helpYourChats => 'Chat kamu';

  @override
  String get helpIntro =>
      'Jawaban untuk pertanyaan umum. Call center membantu kalau jawabannya belum cukup.';

  @override
  String get helpStartOver => 'Mulai ulang';

  @override
  String get helpBotName => 'Asisten MIZAN';

  @override
  String get helpTyping => 'Mengetik';

  @override
  String get raceScopeMyRole => 'Role Saya';

  @override
  String get raceScopeTopPerson => 'Top Person';

  @override
  String get raceMetricPosition => 'Posisi';

  @override
  String get raceMetricAcquisition => 'Akuisisi';

  @override
  String get raceMetricAverageBalance => 'Saldo Rata-rata';

  @override
  String get raceMetricReward => 'Reward';

  @override
  String get raceYouToday => 'Posisi kamu hari ini';

  @override
  String get raceYouTodayAll => 'Posisi kamu hari ini (semua role)';

  @override
  String get raceYouSeason => 'Posisi kamu season ini';

  @override
  String get raceYouSeasonAll => 'Posisi kamu season ini (semua role)';

  @override
  String get raceToday => 'Hari ini';

  @override
  String get raceTopChampions => 'Top Champions';

  @override
  String raceUpdated(String date, String time) {
    return '$date · diperbarui $time';
  }

  @override
  String get raceNotRanked => 'Belum masuk peringkat';

  @override
  String raceRankOf(int rank, String total) {
    return '#$rank dari $total';
  }

  @override
  String get raceYou => 'Kamu';

  @override
  String raceLeadsBy(String name, String amount) {
    return '$name unggul $amount';
  }

  @override
  String raceMonthlyTrend(String metric) {
    return 'Tren $metric Bulanan';
  }

  @override
  String raceTop3AndYou(String unit) {
    return 'Top 3 + kamu · $unit';
  }

  @override
  String get raceUnitTrillion => 'dalam triliun Rupiah';

  @override
  String get raceUnitBillion => 'dalam miliar Rupiah';

  @override
  String get raceUnitMillion => 'dalam juta Rupiah';

  @override
  String get raceUnitThousand => 'dalam ribu Rupiah';

  @override
  String get raceUnitRupiah => 'dalam Rupiah';

  @override
  String get raceNotLoaded => 'Data Race tidak bisa dimuat.';

  @override
  String racePlaceNotOpened(String name) {
    return 'Posisi $name tidak bisa dibuka.';
  }

  @override
  String get raceSeeRanking => 'Lihat ranking';

  @override
  String get raceBackToTop => 'Kembali ke atas';

  @override
  String get raceNoData =>
      'Belum ada data Race.\nUnggah laporannya di halaman Race Data admin.';

  @override
  String get racePodium => 'Podium Hari Ini';

  @override
  String raceSeason(int year) {
    return 'Season $year';
  }

  @override
  String racePeople(String scope, int count) {
    return '$scope · $count orang';
  }

  @override
  String get raceRankBy => 'Urutkan berdasarkan';

  @override
  String get raceFindSales => 'Cari sales';

  @override
  String get raceIntroLabel => 'Intro Top Champions. Ketuk untuk lewati.';

  @override
  String get raceTapToSkip => 'Ketuk untuk lewati';

  @override
  String get raceSearchHint => 'Nama atau kode sales';

  @override
  String get raceSearchFailed => 'Pencarian sedang tidak bisa dilakukan.';

  @override
  String get raceSearchPrompt => 'Ketik nama atau kode sales.';

  @override
  String get raceSearchNone => 'Tidak ada yang ditemukan di peringkat ini.';

  @override
  String raceYouName(String name) {
    return 'Kamu ($name)';
  }

  @override
  String get prayerImsak => 'Imsak';

  @override
  String get prayerFajr => 'Subuh';

  @override
  String get prayerSunrise => 'Terbit';

  @override
  String get prayerDhuha => 'Dhuha';

  @override
  String get prayerDhuhr => 'Dzuhur';

  @override
  String get prayerAsr => 'Ashar';

  @override
  String get prayerMaghrib => 'Maghrib';

  @override
  String get prayerIsha => 'Isya';

  @override
  String prayerItsTime(String prayer, String city) {
    return 'Waktunya $prayer · $city';
  }

  @override
  String get prayerTimesLabel => 'JADWAL SALAT';

  @override
  String get prayerNextLabel => 'SALAT BERIKUTNYA';

  @override
  String get prayerNow => 'sekarang';

  @override
  String prayerInHours(int h, int m) {
    return '${h}j ${m}m lagi';
  }

  @override
  String prayerInMinutes(int m) {
    return '${m}m lagi';
  }

  @override
  String prayerInSeconds(int m, String s) {
    return '${m}m ${s}d lagi';
  }

  @override
  String get prayerFindingLocation => 'Mencari lokasi kamu…';

  @override
  String get prayerTapChooseCity => 'Ketuk untuk memilih kota';

  @override
  String get prayerLoading => 'Memuat jadwal salat…';

  @override
  String get prayerNotLoaded =>
      'Jadwal tidak bisa dimuat. Ketuk untuk coba lagi.';

  @override
  String get prayerChooseYourCity => 'Pilih kota kamu';

  @override
  String get prayerSearchCity => 'Cari kota atau kabupaten';

  @override
  String get prayerChooseCity => 'Pilih kota';

  @override
  String prayerSemantics(String location, String next, String countdown) {
    return 'Jadwal salat, $location. $next, $countdown. Ketuk untuk ganti kota.';
  }

  @override
  String get prayerYourLocation => 'Lokasi kamu';

  @override
  String get prayerSourceTitle => 'Sumber jadwal';

  @override
  String get prayerSourceKemenag => 'Jadwal resmi Kemenag RI';

  @override
  String prayerSourceKemenagBody(String city) {
    return 'Untuk $city, dari daftar kota Kemenag (lewat myquran.com). Kota mengikuti lokasi kamu dan berganti saat kamu pindah lebih dari 30 km.';
  }

  @override
  String prayerSourceManualBody(String city) {
    return 'Untuk $city, kota yang kamu pilih sendiri. Kalau kamu pindah lebih dari 30 km, jadwal kembali mengikuti lokasi kamu.';
  }

  @override
  String get prayerSourceCalculated => 'Dihitung dari lokasi kamu';

  @override
  String prayerSourceCalculatedBody(String place) {
    return '$place belum cocok dengan daftar kota Kemenag, jadi jadwal dihitung dari koordinat GPS dengan kriteria Kemenag (Subuh 20°, Isya 18°). Bisa beda sekitar 1 menit dari jadwal resmi.';
  }

  @override
  String get prayerChangeCity => 'Ganti kota';

  @override
  String get prayerChooseKemenagCity => 'Pilih kota Kemenag';

  @override
  String get prayerFollowLocation => 'Ikuti lokasi saya';

  @override
  String get prayerLocationUnavailable =>
      'Lokasi tidak tersedia. Nyalakan lokasi dan izinkan MIZAN memakainya.';

  @override
  String get inboxNotLoaded => 'Notifikasi kamu tidak bisa dimuat.';

  @override
  String get inboxMarkAllRead => 'Tandai semua dibaca';

  @override
  String get inboxEmpty =>
      'Belum ada notifikasi.\nPengingat dan kabar dari admin akan muncul di sini.';

  @override
  String get loginRamadan => 'Ramadan\nMubarak.';

  @override
  String get loginRamadanMessage => 'Selamat menunaikan ibadah puasa.';

  @override
  String get loginNyepi => 'Selamat\nNyepi.';

  @override
  String loginNyepiMessage(int year) {
    return 'Tahun Baru Saka $year. Damai untuk semua.';
  }

  @override
  String get loginImlek => 'Gong Xi\nFa Cai.';

  @override
  String get loginImlekMessage => 'Semoga tahun ini makin sukses.';

  @override
  String get loginImlekLabel => 'IMLEK';

  @override
  String loginChineseYear(String animal, String element) {
    return '$animal $element';
  }

  @override
  String get zodiacRat => 'Tikus';

  @override
  String get zodiacOx => 'Kerbau';

  @override
  String get zodiacTiger => 'Macan';

  @override
  String get zodiacRabbit => 'Kelinci';

  @override
  String get zodiacDragon => 'Naga';

  @override
  String get zodiacSnake => 'Ular';

  @override
  String get zodiacHorse => 'Kuda';

  @override
  String get zodiacGoat => 'Kambing';

  @override
  String get zodiacMonkey => 'Monyet';

  @override
  String get zodiacRooster => 'Ayam';

  @override
  String get zodiacDog => 'Anjing';

  @override
  String get zodiacPig => 'Babi';

  @override
  String get elementWood => 'Kayu';

  @override
  String get elementFire => 'Api';

  @override
  String get elementEarth => 'Tanah';

  @override
  String get elementMetal => 'Logam';

  @override
  String get elementWater => 'Air';

  @override
  String get rupiahThousand => ' rb';

  @override
  String get rupiahMillion => ' jt';

  @override
  String get rupiahBillion => ' M';

  @override
  String get rupiahTrillion => ' T';

  @override
  String get decimalSeparator => ',';

  @override
  String get profileTutorial => 'Tutorial';

  @override
  String get profileArrangeHome => 'Atur Home';

  @override
  String get homePartsHint =>
      'Geser untuk mengubah urutan. Matikan yang tidak perlu.';

  @override
  String get homePartsPrayer => 'Jadwal salat';

  @override
  String get homePartsCampaigns => 'Banner Campaign';

  @override
  String get homePartsReset => 'Atur ulang';

  @override
  String get homePartsSaveFailed => 'Gagal menyimpan. Coba lagi.';

  @override
  String homePartsDrag(String part) {
    return 'Geser untuk memindahkan $part';
  }

  @override
  String get tutorialSkip => 'Lewati';

  @override
  String get tutorialNext => 'Lanjut';

  @override
  String get tutorialDone => 'Mengerti';

  @override
  String tutorialStep(int step, int total) {
    return '$step dari $total';
  }

  @override
  String get tutorialPrayerTitle => 'Jadwal sholat';

  @override
  String get tutorialPrayerBody =>
      'Hitung mundur ke waktu sholat berikutnya di kotamu. Ketuk kartunya untuk ganti kota.';

  @override
  String get tutorialPrayerAdzan =>
      'Adzan berbunyi di setiap waktu sholat, meski aplikasi ditutup. Matikan kapan saja di My Profile.';

  @override
  String get tutorialRaceTitle => 'Race kamu hari ini';

  @override
  String get tutorialRaceBody =>
      'Peringkat dan volume Rupiah kamu hari ini di peranmu, plus siapa yang memimpin. Ketuk untuk buka Race lengkap.';

  @override
  String get tutorialHelpTitle => 'Butuh bantuan?';

  @override
  String get tutorialHelpBody =>
      'Tanya apa saja ke asisten MIZAN, atau lanjut ke Call Center. Tutorial ini bisa dibuka lagi di My Profile.';

  @override
  String get privacyTitle => 'Kebijakan Privasi';

  @override
  String privacyUpdated(String date) {
    return 'Terakhir diperbarui $date';
  }

  @override
  String get privacyNotLoaded => 'Kebijakan privasi tidak bisa dimuat.';

  @override
  String get tutorialChooseBody => 'Mulai dari awal, atau pilih satu fitur.';

  @override
  String get tutorialFromStart => 'Dari awal';

  @override
  String get tutorialFromStartBody => 'Home, Race, lalu My Profile';

  @override
  String get tutorialHomeBody =>
      'Jadwal sholat, Race kamu hari ini, dan bantuan';

  @override
  String get tutorialRaceSectionBody => 'Peringkat, Podium, dan pencarian';

  @override
  String get tutorialProfileSectionBody =>
      'Foto, RM Workstation, dan pengaturan';

  @override
  String get tutorialRaceControlsTitle => 'Atur Race-mu';

  @override
  String get tutorialRaceControlsBody =>
      'Pilih siapa yang dibandingkan, lihat Hari ini atau Season, lalu ganti urutannya lewat Urutkan berdasarkan.';

  @override
  String get tutorialRacePodiumTitle => 'Podium Top 3';

  @override
  String get tutorialRacePodiumBody =>
      'Tiga teratas hari ini beserta volume Rupiah-nya. Di Season, bagian ini menjadi grafik tren tiap bulan.';

  @override
  String get tutorialRaceSearchTitle => 'Cari siapa saja';

  @override
  String get tutorialRaceSearchBody =>
      'Ketuk untuk mencari nama dan langsung lompat ke barisnya di peringkat.';

  @override
  String get tutorialProfileCardTitle => 'Profilmu';

  @override
  String get tutorialProfileCardBody =>
      'Ketuk foto untuk melihatnya, atau ikon kamera untuk menggantinya.';

  @override
  String get tutorialWorkstationTitle => 'RM Workstation';

  @override
  String get tutorialWorkstationBody =>
      'Saldo akhir bulan dan peringkatmu selama 12 bulan terakhir. Ketuk bulan di grafik untuk melihat angkanya.';

  @override
  String get tutorialSettingsTitle => 'Pengaturan';

  @override
  String get tutorialSettingsBody =>
      'Ganti agama, bahasa, dan adzan. Bantuan, Tutorial, dan Kebijakan Privasi juga ada di sini.';
}
