## 0.2.0

- Kota mengikuti lokasi: dicek saat kartu dimulai dan setiap app kembali ke depan, dicari ulang setelah HP pindah lebih dari 30 km (`PrayerRepository.followLocation`). Kota yang dipilih manual bertahan sampai HP pindah sejauh itu.
- Tempat yang tidak cocok dengan daftar kota Kemenag dapat jadwal hitungan sendiri dari koordinat GPS dengan kriteria Kemenag (`calculatePrayerTimes`), selisih paling banyak 1 menit dari myquran.com.
- Tombol info di kartu: sumber jadwal (Kemenag atau hitungan), pilih kota Kemenag, dan kembali ikuti lokasi.
- Breaking: `savedCity`, `saveCity`, `locateCity` diganti `savedChoice`, `choose`, `followLocation`. `placeNames` sekarang menerima posisi, dan ada `position` untuk mengganti GPS. `PrayerTexts` punya teks baru (`yourLocation`, `source*`, `changeCity`, `chooseKemenagCity`, `followLocation`, `locationUnavailable`).

## 0.1.0

- Dipindah dari mizan_go_mobile (`lib/features/prayer`): jadwal salat myquran.com, kartu Rive "Prayer Card", pilih kota, dan alarm adzan.
