# Rent Wheels - Aplikasi Rental Mobil

Database: MySQL `rental` (tabel `petugas`, `customer`, `mobil`, `sewa`), warisan dari aplikasi PHP native
di folder induk.

## Menjalankan

```bash
composer install
npm install && npm run build   # aset sudah ter-build di public/build; ulangi bila mengubah view/CSS/JS
php artisan migrate            # aman untuk database lama
php artisan serve              # http://127.0.0.1:8000
```

Saat mengembangkan tampilan: `npm run dev` (hot reload). Atau di Laragon, arahkan virtual host ke `public/`.

Stack tampilan: Blade + Tailwind CSS 4 + Alpine.js + ikon Lucide + font Plus Jakarta Sans. Warna tema dan status diatur di `resources/css/app.css` (`@theme`).

## Menu

| Menu | Isi |
|---|---|
| Dashboard | Papan armada (status tiap mobil), pekerjaan hari ini, jadwal terdekat, grafik pendapatan 6/12 bulan, pemakaian mobil. |
| Sewa Aktif | Daftar mobil yang sedang disewa (filter terlambat), sewa baru, ubah, batalkan, kembalikan. |
| Laporan | Semua transaksi, filter status/tanggal, ringkasan, unduh CSV (Excel), nota PDF. |
| Mobil | Grid armada + foto, filter status, tambah/ubah/hapus. |
| Customer | Data penyewa + No. KTP/SIM + foto identitas, riwayat sewa, blacklist. |
| Petugas | *(khusus admin)* Tambah/hapus akun, atur peran, pengaturan email. Pendaftaran publik ditutup. Ganti password lewat menu akun. |
| Log aktivitas | *(khusus admin)* Jejak siapa melakukan apa dan kapan: sewa/booking, pembayaran & DP, pembatalan, penghapusan, data master, blacklist, peran, login (termasuk yang gagal). Filter per petugas, jenis, tanggal. |

### Peran

- **Admin**: semua menu, termasuk Petugas, pengaturan email, dan menghapus mobil/customer.
- **Petugas**: operasional harian (sewa, kalender, laporan, tambah/ubah mobil dan customer), tanpa menu Petugas dan tanpa tombol hapus.
- Akun yang sudah ada sebelum fitur peran otomatis menjadi admin. Peran tidak bisa diubah untuk akun sendiri, dan minimal selalu ada satu admin.

## Aturan bisnis (`config/rental.php`, bisa diubah lewat `.env`)

- **Biaya sewa** = harga per hari × jumlah hari. Setiap 24 jam yang dimulai dihitung 1 hari (minimal 1 hari).
- **Denda keterlambatan**
  - toleransi `RENTAL_TOLERANSI_MENIT` (default 30 menit) tanpa denda;
  - setiap hari penuh terlambat = 1× harga harian;
  - sisa jam = `RENTAL_DENDA_PER_JAM_PERSEN` (default 10%) harga harian per jam, **maksimal 1× harga harian**.
- Denda selalu dihitung ulang di server; angka di browser hanya pratinjau.
- **Uang muka (DP)** opsional, diisi saat membuat atau mengubah sewa/booking (maksimal sebesar biaya sewa).
  Saat pengembalian yang ditagih hanya **sisa** = biaya sewa + denda + kerusakan − DP.
  Status bayar: *Belum bayar* → *DP* → *Lunas* (saat mobil dikembalikan). Bila dibatalkan, DP tetap tercatat di Laporan
  untuk dikembalikan secara manual bila perlu.
- Menghapus transaksi permanen dari Laporan hanya bisa dilakukan admin.
- **Blacklist customer** (khusus admin, wajib alasan): customer tidak bisa dipilih untuk sewa/booking baru dan booking
  yang sudah ada tidak bisa diserahkan. Sewa yang sedang berjalan tetap bisa dikembalikan seperti biasa.
- No. KTP/SIM opsional tapi unik (tidak boleh dipakai dua customer).
- Transaksi lama (sebelum aturan per hari) disimpan dengan `subtotal = harga`, jadi laporan historis tidak berubah.
- Customer tidak bisa menyewa dua mobil sekaligus; mobil yang disewa tidak bisa disewa lagi.
- Mobil/customer yang punya riwayat sewa tidak bisa dihapus.
- Password lama (teks biasa) otomatis di-hash saat petugas itu login pertama kali.

## Reservasi & kalender

- Alur status: **Booking** (dipesan) → **Berjalan** (mobil diserahkan) → **Selesai**; bisa juga **Batal** (tetap tercatat).
- Jadwal bentrok dicek otomatis, dengan jeda `RENTAL_JEDA_MENIT` (default 60 menit) antar sewa per mobil.
  Mobil yang terlambat dianggap terpakai sampai benar-benar dikembalikan.
- Sewa "langsung" hanya untuk mulai ≤ `RENTAL_SERAH_TERIMA_MENIT` (default 120) dari sekarang; lebih dari itu harus booking.
- Menu **Kalender**: jadwal 14 hari per mobil; klik area kosong untuk membuat booking.

## Email ke customer

| Kapan | Email |
|---|---|
| Booking dibuat | Konfirmasi booking |
| `RENTAL_PENGINGAT_AMBIL_JAM` (24) jam sebelum ambil | Pengingat pengambilan |
| `RENTAL_PENGINGAT_KEMBALI_JAM` (3) jam sebelum batas | Pengingat pengembalian |
| Lewat batas + toleransi | Pemberitahuan terlambat + perkiraan denda |
| Mobil dikembalikan | Nota (PDF terlampir) |

Customer tanpa email dilewati. Setiap email tercatat (tabel `pengingat_email`) sehingga tidak terkirim dua kali;
riwayat & email uji ada di menu **Petugas**. Tombol "Kirim pengingat" di menu aksi tiap sewa untuk kirim ulang manual.

**Mengaktifkan pengiriman sungguhan** (default `MAIL_MAILER=log` = hanya ditulis ke `storage/logs/laravel.log`):
isi bagian email di `.env` (contoh Gmail sudah ada sebagai komentar — butuh *App Password* Google), lalu
`php artisan config:clear` dan kirim email uji dari menu Petugas.

**Pengingat terjadwal** butuh penjadwal yang berjalan:
- dobel-klik `jalankan-pengingat.bat` (jalankan `php artisan schedule:work`, biarkan jendelanya terbuka), atau
- Windows Task Scheduler: jalankan `php artisan schedule:run` di folder proyek setiap 1 menit.

Cek manual: `php artisan rental:kirim-pengingat`.

## Testing

```bash
mysql -uroot -e "CREATE DATABASE IF NOT EXISTS rental_test"
php artisan test
```
