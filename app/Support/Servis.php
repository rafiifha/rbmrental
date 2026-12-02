<?php

namespace App\Support;

use App\Models\Mobil;
use App\Models\Sewa;
use App\Models\ServisMobil;
use Carbon\Carbon;

/**
 * Menentukan kapan mobil perlu servis, dari dua batas (mana yang lebih dulu tercapai):
 *  - hari pemakaian (mobil dibawa customer) sejak servis terakhir;
 *  - lama waktu kalender sejak servis terakhir.
 * Mobil yang belum pernah dicatat servisnya dihitung dari seluruh riwayat sewa.
 */
class Servis
{
    public const OK = 'ok';

    public const SEGERA = 'segera';

    public const JATUH_TEMPO = 'jatuh_tempo';

    /**
     * @param  array<int, int>|null  $idMobil  null = semua mobil
     * @return array<int, array{level: string, persen: int, terakhir: ?Carbon, hari_pakai: float, batas_hari: int, bulan: ?int, batas_bulan: int, ket: string}>
     */
    public static function status(?array $idMobil = null): array
    {
        $batasHari = max(1, (int) config('rental.servis_hari_pakai'));
        $batasBulan = max(1, (int) config('rental.servis_bulan'));
        $segera = (float) config('rental.servis_segera_persen');

        $ids = $idMobil ?? Mobil::pluck('id_mobil')->all();
        if (! $ids) {
            return [];
        }

        $terakhir = ServisMobil::whereIn('id_mobil', $ids)->groupBy('id_mobil')
            ->selectRaw('id_mobil, MAX(tanggal) AS tgl')->pluck('tgl', 'id_mobil');

        $sewaPerMobil = Sewa::whereIn('id_mobil', $ids)
            ->where(fn ($q) => $q->selesai()->orWhere(fn ($q) => $q->aktif()))
            ->get()->groupBy('id_mobil');

        $hasil = [];
        foreach ($ids as $id) {
            $sejak = isset($terakhir[$id]) ? Carbon::parse($terakhir[$id])->startOfDay() : null;

            $menit = 0;
            foreach ($sewaPerMobil->get($id, collect()) as $s) {
                $mulai = $sejak ? $s->mulai()->max($sejak) : $s->mulai();
                $selesai = $s->akhirPemakaian()->min(now());
                if ($selesai->greaterThan($mulai)) {
                    $menit += $mulai->diffInMinutes($selesai);
                }
            }

            $hariPakai = round($menit / 1440, 1);
            $bulan = $sejak ? (int) floor($sejak->diffInMonths(now())) : null;
            $persen = (int) round(max($hariPakai / $batasHari, $bulan !== null ? $bulan / $batasBulan : 0) * 100);

            $level = match (true) {
                $persen >= 100 => self::JATUH_TEMPO,
                $persen >= $segera => self::SEGERA,
                default => self::OK,
            };

            $ket = round($hariPakai).'/'.$batasHari.' hari pakai'
                .($sejak ? ' · servis terakhir '.$sejak->translatedFormat('d M Y') : ' · belum ada catatan servis');

            $hasil[$id] = [
                'level' => $level, 'persen' => $persen, 'terakhir' => $sejak,
                'hari_pakai' => $hariPakai, 'batas_hari' => $batasHari,
                'bulan' => $bulan, 'batas_bulan' => $batasBulan, 'ket' => $ket,
            ];
        }

        return $hasil;
    }

    /** @return array<int, int> id mobil yang perlu atau segera servis */
    public static function perluServis(): array
    {
        return array_keys(array_filter(self::status(), fn ($s) => $s['level'] !== self::OK));
    }

    public static function label(string $level): ?string
    {
        return [self::JATUH_TEMPO => 'Perlu servis', self::SEGERA => 'Servis segera'][$level] ?? null;
    }
}
