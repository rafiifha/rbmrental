<?php

namespace App\Support;

use App\Mail\SewaMail;
use App\Models\PengingatEmail;
use App\Models\Sewa;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Mengirim email ke customer dan mencatatnya. Kegagalan kirim (mis. SMTP mati)
 * tidak pernah menggagalkan proses sewa; hanya dicatat sebagai "gagal".
 */
class Pengingat
{
    /**
     * @param  bool  $paksa  kirim walaupun jenis ini sudah pernah terkirim (tombol kirim manual)
     * @return string terkirim | gagal | tanpa_email | sudah_terkirim
     */
    public static function kirim(Sewa $sewa, string $jenis, bool $paksa = false): string
    {
        $sewa->loadMissing(['customer', 'mobil']);
        $email = trim((string) $sewa->customer?->email);

        if ($email === '') {
            return 'tanpa_email';
        }

        if (! $paksa && self::sudahTerkirim($sewa, $jenis)) {
            return 'sudah_terkirim';
        }

        try {
            Mail::to($email, $sewa->customer->nama_customer)->send(new SewaMail($sewa, $jenis));
            $status = 'terkirim';
            $error = null;
        } catch (Throwable $e) {
            Log::warning("Gagal kirim email {$jenis} {$sewa->id_sewa}: ".$e->getMessage());
            $status = 'gagal';
            $error = mb_substr($e->getMessage(), 0, 1000);
        }

        PengingatEmail::create(['id_sewa' => $sewa->id_sewa, 'jenis' => $jenis, 'email' => $email, 'status' => $status, 'error' => $error]);

        return $status;
    }

    /**
     * Pengingat kembali/terlambat hanya dihitung "sudah" bila dikirim untuk batas kembali yang berlaku
     * sekarang, sehingga setelah sewa diperpanjang pengingat untuk batas baru tetap terkirim.
     */
    public static function sudahTerkirim(Sewa $sewa, string $jenis): bool
    {
        $sejak = match ($jenis) {
            PengingatEmail::KEMBALI => $sewa->batasKembali()->subHours(config('rental.pengingat_kembali_jam')),
            PengingatEmail::TERLAMBAT => $sewa->batasKembali(),
            default => null,
        };

        return PengingatEmail::where('id_sewa', $sewa->id_sewa)->where('jenis', $jenis)->where('status', 'terkirim')
            ->when($sejak, fn ($q) => $q->where('created_at', '>=', $sejak))
            ->exists();
    }

    /** Jenis pengingat yang paling relevan untuk kondisi sewa saat ini (dipakai tombol kirim manual). */
    public static function jenisSaatIni(Sewa $sewa): ?string
    {
        return match (true) {
            $sewa->isSelesai() => PengingatEmail::NOTA,
            $sewa->isDipesan() => PengingatEmail::AMBIL,
            $sewa->terlambat() => PengingatEmail::TERLAMBAT,
            $sewa->isBerjalan() => PengingatEmail::KEMBALI,
            default => null,
        };
    }

    /**
     * Dijalankan terjadwal: kirim semua pengingat yang sudah waktunya.
     *
     * @return array<string, int> jumlah terkirim per jenis
     */
    public static function jalankan(): array
    {
        $hasil = array_fill_keys([PengingatEmail::AMBIL, PengingatEmail::KEMBALI, PengingatEmail::TERLAMBAT, 'gagal'], 0);
        $sekarang = now();

        // Pengingat ambil: booking yang mulai dalam N jam ke depan.
        $booking = Sewa::with(['customer', 'mobil'])->dipesan()
            ->whereHas('customer', fn ($q) => $q->whereNotNull('email')->where('email', '!=', ''))
            ->get()
            ->filter(fn (Sewa $s) => $s->mulai()->isFuture()
                && $s->mulai()->lessThanOrEqualTo($sekarang->copy()->addHours(config('rental.pengingat_ambil_jam')))
                && ! self::konfirmasiBaruSaja($s));

        foreach ($booking as $s) {
            self::hitung($hasil, PengingatEmail::AMBIL, self::kirim($s, PengingatEmail::AMBIL));
        }

        $berjalan = Sewa::with(['customer', 'mobil'])->aktif()
            ->whereHas('customer', fn ($q) => $q->whereNotNull('email')->where('email', '!=', ''))
            ->get();

        foreach ($berjalan as $s) {
            $batas = $s->batasKembali();

            if ($sekarang->greaterThan($batas->copy()->addMinutes(config('rental.toleransi_menit')))) {
                self::hitung($hasil, PengingatEmail::TERLAMBAT, self::kirim($s, PengingatEmail::TERLAMBAT));
            } elseif ($sekarang->lessThan($batas)
                && $sekarang->greaterThanOrEqualTo($batas->copy()->subHours(config('rental.pengingat_kembali_jam')))) {
                self::hitung($hasil, PengingatEmail::KEMBALI, self::kirim($s, PengingatEmail::KEMBALI));
            }
        }

        return $hasil;
    }

    /** Konfirmasi booking baru dikirim < 6 jam lalu sudah berisi jadwal ambil, jadi pengingat ambil dilewati. */
    private static function konfirmasiBaruSaja(Sewa $s): bool
    {
        return PengingatEmail::where('id_sewa', $s->id_sewa)->where('jenis', PengingatEmail::KONFIRMASI)
            ->where('status', 'terkirim')->where('created_at', '>=', now()->subHours(6))->exists();
    }

    private static function hitung(array &$hasil, string $jenis, string $status): void
    {
        if ($status === 'terkirim') {
            $hasil[$jenis]++;
        } elseif ($status === 'gagal') {
            $hasil['gagal']++;
        }
    }
}
