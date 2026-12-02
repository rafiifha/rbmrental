<?php

/*
 * Aturan bisnis rental. Bisa diubah lewat .env tanpa menyentuh kode.
 */
return [

    // Keterlambatan sampai batas ini tidak dikenai denda.
    'toleransi_menit' => (int) env('RENTAL_TOLERANSI_MENIT', 30),

    // Denda per jam keterlambatan, persen dari harga sewa harian.
    'denda_per_jam_persen' => (float) env('RENTAL_DENDA_PER_JAM_PERSEN', 10),

    // Denda untuk satu hari keterlambatan tidak pernah melebihi
    // (persen ini x harga harian). 100 = maksimal 1x harga harian per hari.
    'denda_maks_per_hari_persen' => (float) env('RENTAL_DENDA_MAKS_PER_HARI_PERSEN', 100),

    // Jeda minimal antar dua sewa pada mobil yang sama (cuci, cek kondisi).
    'jeda_menit' => (int) env('RENTAL_JEDA_MENIT', 60),

    // Sewa "langsung" (mobil diserahkan saat itu) hanya boleh dimulai paling
    // lambat sekian menit dari sekarang. Lebih dari itu harus berupa booking.
    'serah_terima_menit' => (int) env('RENTAL_SERAH_TERIMA_MENIT', 120),

    // ---- Email pengingat ke customer -------------------------------------
    // Kirim pengingat pengambilan sekian jam sebelum jadwal ambil booking.
    'pengingat_ambil_jam' => (int) env('RENTAL_PENGINGAT_AMBIL_JAM', 24),

    // Kirim pengingat pengembalian sekian jam sebelum batas kembali.
    'pengingat_kembali_jam' => (int) env('RENTAL_PENGINGAT_KEMBALI_JAM', 3),

    // Opsional: salinan (BCC) setiap email ke alamat kantor.
    'email_bcc' => env('RENTAL_EMAIL_BCC'),

    // ---- Profil customer di form sewa ------------------------------------
    // Minimal sewa selesai (tanpa pernah telat) untuk label "Langganan".
    'profil_min_langganan' => (int) env('RENTAL_PROFIL_MIN_LANGGANAN', 3),

    // "Sering telat": telat sekian kali, atau persentase telat >= nilai ini (min. 2 sewa selesai).
    'profil_telat_kali' => (int) env('RENTAL_PROFIL_TELAT_KALI', 3),
    'profil_telat_persen' => (float) env('RENTAL_PROFIL_TELAT_PERSEN', 30),

    // "Sering batal": batal minimal sekian kali dan tidak kurang dari jumlah sewa selesai.
    'profil_batal_kali' => (int) env('RENTAL_PROFIL_BATAL_KALI', 2),

    // ---- Diskon otomatis ---------------------------------------------------
    // Sewa panjang, format "minimal_hari:persen" dipisah koma. Dipakai tingkat tertinggi
    // yang terpenuhi. Kosongkan untuk mematikan. Contoh: "7:10,14:15".
    'diskon_durasi' => env('RENTAL_DISKON_DURASI', '7:10,14:15'),

    // Tambahan diskon untuk customer berlabel "Langganan". 0 = mati.
    'diskon_langganan_persen' => (float) env('RENTAL_DISKON_LANGGANAN_PERSEN', 5),

    // Batas total diskon (durasi + langganan).
    'diskon_maks_persen' => (float) env('RENTAL_DISKON_MAKS_PERSEN', 20),

    // ---- Jadwal servis -----------------------------------------------------
    // Mobil perlu servis setelah dipakai customer sekian hari (akumulasi) ATAU
    // sekian bulan sejak servis terakhir, mana yang lebih dulu.
    'servis_hari_pakai' => (int) env('RENTAL_SERVIS_HARI_PAKAI', 60),
    'servis_bulan' => (int) env('RENTAL_SERVIS_BULAN', 6),

    // Mulai diberi tanda "Servis segera" saat mencapai persen ini dari batas.
    'servis_segera_persen' => (float) env('RENTAL_SERVIS_SEGERA_PERSEN', 80),

    // Kontak yang dicantumkan di email.
    'kontak' => env('RENTAL_KONTAK', ''),

];
