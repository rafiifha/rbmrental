<?php

namespace App\Support;

use App\Models\Mobil;
use App\Models\Sewa;
use Illuminate\Support\Facades\DB;

/**
 * Angka-angka "pintar" untuk dashboard: pemakaian armada, perkiraan pendapatan,
 * pola hari ramai, dan ringkasan pekerjaan hari ini.
 */
class Statistik
{
    /** Batas persentase pemakaian untuk label. */
    public const JARANG = 20;

    public const LARIS = 70;

    /**
     * Persentase waktu tiap mobil dipakai customer dalam $hari terakhir, plus pendapatannya.
     * Booking yang belum diambil tidak dihitung (mobil belum benar-benar dipakai).
     *
     * @return array<int, array{mobil: Mobil, persen: float, hari: float, pendapatan: int, label: string|null}>
     */
    public static function pemakaianMobil(int $hari = 30): array
    {
        $akhir = now();
        $awal = now()->subDays($hari);
        $totalMenit = $hari * 1440;

        $sewas = Sewa::where(fn ($q) => $q->selesai()->orWhere(fn ($q) => $q->aktif()))
            ->whereDate('tlg_sewa', '<=', $akhir)
            ->where(fn ($q) => $q->aktif()
                ->orWhereDate('tgl_pengembalian', '>=', $awal)
                ->orWhereDate('tgl_kembali', '>=', $awal))
            ->get();

        $menit = [];
        $pendapatan = [];
        foreach ($sewas as $s) {
            $mulai = $s->mulai()->max($awal);
            $selesai = $s->akhirPemakaian()->min($akhir);
            if ($selesai->greaterThan($mulai)) {
                $menit[$s->id_mobil] = ($menit[$s->id_mobil] ?? 0) + $mulai->diffInMinutes($selesai);
            }
            if ($s->isSelesai() && $s->tgl_pengembalian?->greaterThanOrEqualTo($awal->copy()->startOfDay())) {
                $pendapatan[$s->id_mobil] = ($pendapatan[$s->id_mobil] ?? 0) + (int) $s->total();
            }
        }

        return Mobil::orderBy('merk')->get()
            ->map(function (Mobil $m) use ($menit, $pendapatan, $totalMenit) {
                $persen = min(100, round(($menit[$m->id_mobil] ?? 0) / $totalMenit * 100, 1));

                return [
                    'mobil' => $m,
                    'persen' => $persen,
                    'hari' => round(($menit[$m->id_mobil] ?? 0) / 1440, 1),
                    'pendapatan' => $pendapatan[$m->id_mobil] ?? 0,
                    'label' => match (true) {
                        $persen >= self::LARIS => 'Laris',
                        $persen < self::JARANG => 'Jarang disewa',
                        default => null,
                    },
                ];
            })
            ->sortByDesc('persen')->values()->all();
    }

    /**
     * Pendapatan bulan ini: yang sudah masuk + biaya sewa berjalan/booking yang jatuh tempo bulan ini.
     *
     * @return array{masuk: float, transaksi: int, tertunda: float, perkiraan: float, bulanLalu: float, perubahan: float|null}
     */
    public static function perkiraanBulanIni(): array
    {
        $nilai = 'COALESCE(SUM(COALESCE(subtotal, harga) + denda + COALESCE(biaya_kerusakan, 0)), 0)';
        $bulan = fn ($q, $t) => $q->whereYear('tgl_pengembalian', $t->year)->whereMonth('tgl_pengembalian', $t->month);

        $ini = $bulan(Sewa::selesai(), now())->toBase()->selectRaw("{$nilai} AS total, COUNT(*) AS jumlah")->first();
        $lalu = (float) $bulan(Sewa::selesai(), now()->subMonthNoOverflow())->toBase()->selectRaw("{$nilai} AS total")->value('total');

        // Sewa berjalan (termasuk yang terlambat) dan booking yang batas kembalinya di bulan ini.
        $tertunda = (float) Sewa::memblokir()
            ->whereDate('tgl_kembali', '<=', now()->endOfMonth())
            ->where(fn ($q) => $q->aktif()->orWhereDate('tgl_kembali', '>=', now()->startOfMonth()))
            ->toBase()->selectRaw('COALESCE(SUM(COALESCE(subtotal, harga)), 0) AS total')->value('total');

        $masuk = (float) $ini->total;
        $perkiraan = $masuk + $tertunda;

        return [
            'masuk' => $masuk,
            'transaksi' => (int) $ini->jumlah,
            'tertunda' => $tertunda,
            'perkiraan' => $perkiraan,
            'bulanLalu' => $lalu,
            'perubahan' => $lalu > 0 ? round(($perkiraan - $lalu) / $lalu * 100) : null,
        ];
    }

    /**
     * Jumlah sewa (bukan batal) per hari mulai dalam 12 bulan terakhir, Senin..Minggu.
     *
     * @return array<int, array{label: string, jumlah: int}>
     */
    public static function polaHari(): array
    {
        // WEEKDAY(): 0 = Senin ... 6 = Minggu
        $data = Sewa::tidakBatal()
            ->whereDate('tlg_sewa', '>=', now()->subYear())
            ->toBase()
            ->selectRaw('WEEKDAY(tlg_sewa) AS h, COUNT(*) AS n')
            ->groupBy(DB::raw('WEEKDAY(tlg_sewa)'))
            ->pluck('n', 'h');

        return collect(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'])
            ->map(fn ($label, $i) => ['label' => $label, 'jumlah' => (int) ($data[$i] ?? 0)])
            ->all();
    }

    /** @return array{ambil: int, kembali: int, terlambat: int} */
    public static function hariIni(): array
    {
        $sekarang = now()->format('Y-m-d H:i:s');

        return [
            'ambil' => Sewa::dipesan()->whereDate('tlg_sewa', '<=', today())->count(),
            'kembali' => Sewa::aktif()->whereDate('tgl_kembali', today())
                ->whereRaw("TIMESTAMP(tgl_kembali, COALESCE(jam_kembali, '00:00:00')) >= ?", [$sekarang])->count(),
            'terlambat' => Sewa::aktif()->whereRaw("TIMESTAMP(tgl_kembali, COALESCE(jam_kembali, '00:00:00')) < ?", [$sekarang])->count(),
        ];
    }
}
