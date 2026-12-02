<?php

namespace App\Support;

use App\Models\Mobil;
use App\Models\Sewa;
use Carbon\CarbonInterface;

/**
 * Mengecek mobil dan customer mana yang bentrok dengan suatu periode sewa.
 * Dipakai oleh form (pratinjau) dan saat menyimpan (validasi final).
 */
class Ketersediaan
{
    /**
     * @return array<int, string> id_mobil => alasan tidak tersedia
     */
    public static function mobilBentrok(CarbonInterface $mulai, CarbonInterface $selesai, ?string $kecualiSewa = null): array
    {
        $hasil = [];

        // Mobil yang ditahan manual (status "Disewa" tanpa sewa berjalan), mis. sedang servis.
        $berjalan = Sewa::aktif()->pluck('id_mobil')->all();
        foreach (Mobil::whereRaw('LOWER(status) = ?', [strtolower(Mobil::DISEWA)])->whereNotIn('id_mobil', $berjalan)->pluck('id_mobil') as $id) {
            $hasil[$id] = 'Ditahan (status Disewa tanpa transaksi)';
        }

        foreach (self::bentrok($mulai, $selesai, $kecualiSewa) as $s) {
            $hasil[$s->id_mobil] ??= self::alasan($s, 'Terpakai');
        }

        return $hasil;
    }

    /**
     * @return array<int, string> id_customer => alasan tidak bisa menyewa
     */
    public static function customerBentrok(CarbonInterface $mulai, CarbonInterface $selesai, ?string $kecualiSewa = null): array
    {
        $hasil = [];
        // Untuk customer tidak perlu jeda: boleh mengembalikan satu mobil lalu langsung menyewa lagi.
        foreach (self::bentrok($mulai, $selesai, $kecualiSewa, jeda: 0) as $s) {
            if ($s->id_customer) {
                $hasil[$s->id_customer] ??= self::alasan($s, 'Punya sewa lain');
            }
        }

        return $hasil;
    }

    /**
     * Waktu mulai paling awal (>= $mulai) di mana tiap mobil bisa disewa selama durasi yang sama
     * tanpa bentrok (termasuk jeda). Null bila tidak bisa diperkirakan: mobil ditahan manual atau
     * masih dibawa customer yang terlambat.
     *
     * @param  array<int, int>  $idMobil
     * @return array<int, string|null> id_mobil => 'Y-m-d H:i'
     */
    public static function kosongBerikutnya(array $idMobil, CarbonInterface $mulai, CarbonInterface $selesai, ?string $kecuali = null): array
    {
        if (! $idMobil) {
            return [];
        }

        $jeda = (int) config('rental.jeda_menit');
        $lama = max(1, (int) $mulai->diffInMinutes($selesai));
        $ditahan = Mobil::whereIn('id_mobil', $idMobil)
            ->whereRaw('LOWER(status) = ?', [strtolower(Mobil::DISEWA)])
            ->whereNotIn('id_mobil', Sewa::aktif()->select('id_mobil'))
            ->pluck('id_mobil')->all();

        $perMobil = Sewa::memblokir()
            ->whereIn('id_mobil', $idMobil)
            ->when($kecuali, fn ($q) => $q->where('id_sewa', '!=', $kecuali))
            ->get()
            ->groupBy('id_mobil');

        $hasil = [];
        foreach ($idMobil as $id) {
            $sewas = $perMobil->get($id, collect());
            if (in_array($id, $ditahan) || $sewas->contains(fn (Sewa $s) => $s->terlambat())) {
                $hasil[$id] = null;

                continue;
            }

            // Interval terpakai [awal - jeda, akhir + jeda) untuk tiap sewa.
            $blok = $sewas->map(fn (Sewa $s) => [
                $s->mulai()->subMinutes($jeda),
                $s->batasKembali()->addMinutes($jeda),
            ])->sortBy(fn ($b) => $b[0])->values();

            $kandidat = collect([$mulai->copy()])
                ->merge($blok->map(fn ($b) => self::bulatkan($b[1])))
                ->filter(fn ($k) => $k->greaterThanOrEqualTo($mulai))
                ->sort()->values();

            $hasil[$id] = optional($kandidat->first(function ($k) use ($blok, $lama) {
                $akhir = $k->copy()->addMinutes($lama);

                return $blok->every(fn ($b) => $b[0]->greaterThanOrEqualTo($akhir) || $b[1]->lessThanOrEqualTo($k));
            }))->format('Y-m-d H:i');
        }

        return $hasil;
    }

    /** Bulatkan ke atas ke kelipatan 15 menit agar saran jam mudah dibaca. */
    private static function bulatkan(CarbonInterface $t): CarbonInterface
    {
        $t = $t->copy()->second(0);
        $sisa = $t->minute % 15;

        return $sisa ? $t->addMinutes(15 - $sisa) : $t;
    }

    private static function bentrok(CarbonInterface $mulai, CarbonInterface $selesai, ?string $kecuali, ?int $jeda = null)
    {
        return Sewa::bentrok($mulai, $selesai, $jeda)
            ->when($kecuali, fn ($q) => $q->where('id_sewa', '!=', $kecuali))
            ->orderBy('tlg_sewa')
            ->get();
    }

    private static function alasan(Sewa $s, string $awalan): string
    {
        $akhir = $s->terlambat() ? 'belum kembali (terlambat)' : $s->batasKembali()->translatedFormat('d M H:i');

        return sprintf('%s %s – %s (%s, %s)', $awalan, $s->mulai()->translatedFormat('d M H:i'), $akhir,
            $s->statusLabel(), $s->id_sewa);
    }
}
