<?php

namespace App\Support;

use App\Models\PengingatEmail as P;
use App\Models\Sewa;

/**
 * Pesan WhatsApp siap kirim lewat link wa.me: petugas klik, WhatsApp terbuka dengan
 * pesan sudah terisi, tinggal tekan kirim. Tidak butuh API atau biaya.
 */
class WhatsApp
{
    /** Ubah no. telepon Indonesia ke format internasional tanpa "+", mis. 0812-3456 -> 628123456. */
    public static function nomor(?string $telp): ?string
    {
        $n = preg_replace('/\D+/', '', (string) $telp);

        $n = match (true) {
            str_starts_with($n, '62') => $n,
            str_starts_with($n, '0') => '62'.substr($n, 1),
            str_starts_with($n, '8') => '62'.$n,
            default => $n,
        };

        return strlen($n) >= 10 && strlen($n) <= 15 ? $n : null;
    }

    /** Link wa.me untuk jenis pesan tertentu (default: yang paling relevan dengan status sewa). */
    public static function link(Sewa $sewa, ?string $jenis = null): ?string
    {
        $sewa->loadMissing(['customer', 'mobil']);
        $nomor = self::nomor($sewa->customer?->no_telpon);
        $jenis ??= Pengingat::jenisSaatIni($sewa);

        if (! $nomor || ! $jenis) {
            return null;
        }

        return 'https://wa.me/'.$nomor.'?text='.rawurlencode(self::pesan($sewa, $jenis));
    }

    /** Label tombol sesuai jenis pesan saat ini. */
    public static function label(Sewa $sewa): string
    {
        return match (Pengingat::jenisSaatIni($sewa)) {
            P::AMBIL => 'WA pengingat ambil',
            P::TERLAMBAT => 'WA pemberitahuan terlambat',
            P::NOTA => 'WA nota',
            default => 'WA pengingat kembali',
        };
    }

    public static function pesan(Sewa $sewa, string $jenis): string
    {
        $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
        $waktu = fn ($t) => $t->translatedFormat('l, d M Y').' pukul '.$t->format('H:i');
        $nama = $sewa->customer?->nama_customer ?? 'Bapak/Ibu';
        $mobil = trim(($sewa->mobil?->merk ?? 'Mobil').' ('.($sewa->mobil?->no_plat ?? '-').')');
        $rental = config('app.name');

        $isi = match ($jenis) {
            P::KONFIRMASI => [
                "Booking Anda sudah kami terima ✅",
                '',
                "No. booking: *{$sewa->id_sewa}*",
                "Mobil: {$mobil}",
                'Diambil: *'.$waktu($sewa->mulai()).'*',
                'Kembali: '.$waktu($sewa->batasKembali()),
                'Biaya sewa: '.$rp($sewa->biayaSewa()).self::ketDiskon($sewa),
            ],
            P::AMBIL => [
                'Mengingatkan jadwal pengambilan mobil Anda:',
                '',
                "No. booking: *{$sewa->id_sewa}*",
                "Mobil: {$mobil}",
                'Diambil: *'.$waktu($sewa->mulai()).'*',
                'Kembali: '.$waktu($sewa->batasKembali()),
                '',
                'Mohon membawa kartu identitas asli saat pengambilan.',
            ],
            P::KEMBALI => [
                'Mengingatkan batas pengembalian mobil Anda:',
                '',
                "No. sewa: *{$sewa->id_sewa}*",
                "Mobil: {$mobil}",
                'Batas kembali: *'.$waktu($sewa->batasKembali()).'*',
                '',
                'Keterlambatan lebih dari '.config('rental.toleransi_menit').' menit dikenakan denda '
                    .(config('rental.denda_per_jam_persen') + 0).'% dari harga harian per jam.',
            ],
            P::TERLAMBAT => [
                'Mobil yang Anda sewa sudah *melewati batas pengembalian*.',
                '',
                "No. sewa: *{$sewa->id_sewa}*",
                "Mobil: {$mobil}",
                'Batas kembali: '.$waktu($sewa->batasKembali()),
                'Perkiraan denda saat ini: *'.$rp(Sewa::hitungDenda((float) $sewa->harga, $sewa->batasKembali(), now())['denda']).'*',
                '',
                'Mohon segera mengembalikan mobil atau menghubungi kami. Denda terus bertambah sampai mobil dikembalikan.',
            ],
            P::NOTA => array_values(array_filter([
                'Terima kasih sudah menyewa di '.$rental.' 🙏',
                '',
                "No. sewa: *{$sewa->id_sewa}*",
                "Mobil: {$mobil}",
                'Biaya sewa: '.$rp($sewa->biayaSewa()).self::ketDiskon($sewa),
                (float) $sewa->denda > 0 ? 'Denda: '.$rp($sewa->denda) : null,
                $sewa->biaya_kerusakan > 0 ? 'Biaya kerusakan: '.$rp($sewa->biaya_kerusakan).($sewa->catatan_kembali ? ' ('.$sewa->catatan_kembali.')' : '') : null,
                '*Total: '.$rp($sewa->total()).'*',
            ], fn ($b) => $b !== null)),
            default => [],
        };

        return implode("\n", [
            "Halo {$nama},",
            '',
            ...$isi,
            '',
            'Salam,',
            $rental.(config('rental.kontak') ? ' · '.config('rental.kontak') : ''),
        ]);
    }

    private static function ketDiskon(Sewa $sewa): string
    {
        return $sewa->diskon > 0 ? ' (sudah termasuk diskon '.$sewa->ket_diskon.')' : '';
    }
}
