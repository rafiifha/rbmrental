<?php

namespace App\Support;

/**
 * Diskon otomatis sewa. Aturan diatur di config/rental.php:
 *  - sewa panjang: tingkat "hari:persen", dipakai tingkat tertinggi yang terpenuhi;
 *  - customer langganan (lihat ProfilCustomer);
 * Kedua diskon dijumlahkan, dibatasi diskon_maks_persen.
 */
class Diskon
{
    /** @return array<int, float> minimal hari => persen, urut naik */
    public static function tingkatDurasi(): array
    {
        $tingkat = [];
        foreach (array_filter(array_map('trim', explode(',', (string) config('rental.diskon_durasi')))) as $t) {
            [$hari, $persen] = array_map('trim', explode(':', $t) + [1 => 0]);
            if ((int) $hari > 0 && (float) $persen > 0) {
                $tingkat[(int) $hari] = (float) $persen;
            }
        }
        ksort($tingkat);

        return $tingkat;
    }

    /**
     * @param  array{label: string}|null  $profil  profil customer dari ProfilCustomer
     * @return array{persen: float, diskon: int, ket: string|null}
     */
    public static function hitung(int $harga, int $durasi, ?array $profil): array
    {
        $persen = 0.0;
        $ket = [];

        $durasiPersen = 0.0;
        foreach (self::tingkatDurasi() as $hari => $p) {
            if ($durasi >= $hari) {
                $durasiPersen = $p;
                $minHari = $hari;
            }
        }
        if ($durasiPersen > 0) {
            $persen += $durasiPersen;
            $ket[] = self::angka($durasiPersen).'% sewa ≥'.$minHari.' hari';
        }

        $langganan = (float) config('rental.diskon_langganan_persen');
        if ($langganan > 0 && ($profil['label'] ?? null) === 'Langganan') {
            $persen += $langganan;
            $ket[] = self::angka($langganan).'% langganan';
        }

        $persen = min($persen, (float) config('rental.diskon_maks_persen'));
        $diskon = (int) round($harga * $durasi * $persen / 100);

        return ['persen' => $persen, 'diskon' => $diskon, 'ket' => $diskon > 0 ? implode(' + ', $ket) : null];
    }

    private static function angka(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, ',', ''), '0'), ',');
    }
}
