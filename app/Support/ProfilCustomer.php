<?php

namespace App\Support;

use App\Models\Sewa;
use Illuminate\Support\Facades\DB;

/**
 * Ringkasan riwayat sewa tiap customer untuk membantu petugas menilai risiko:
 * berapa kali menyewa, terlambat (kena denda), membatalkan, dan apakah sedang menunggak.
 */
class ProfilCustomer
{
    /**
     * @param  array<int, int>|null  $idCustomer  null = semua customer
     * @return array<int, array{selesai: int, telat: int, batal: int, menunggak: int, denda: int, label: string, nada: string, catatan: string}>
     */
    public static function untuk(?array $idCustomer = null): array
    {
        $berjalan = "COALESCE(status, '".Sewa::TIDAK_SELESAI."') = '".Sewa::TIDAK_SELESAI."'";

        $baris = DB::table('sewa')
            ->whereNotNull('id_customer')
            ->when($idCustomer !== null, fn ($q) => $q->whereIn('id_customer', $idCustomer))
            ->groupBy('id_customer')
            ->selectRaw('id_customer')
            ->selectRaw('SUM(status = ?) AS selesai', [Sewa::SELESAI])
            ->selectRaw('SUM(status = ? AND denda > 0) AS telat', [Sewa::SELESAI])
            ->selectRaw('SUM(status = ?) AS batal', [Sewa::BATAL])
            ->selectRaw("SUM({$berjalan} AND TIMESTAMP(tgl_kembali, COALESCE(jam_kembali, '00:00:00')) < ?) AS menunggak", [now()->format('Y-m-d H:i:s')])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN denda ELSE 0 END), 0) AS denda', [Sewa::SELESAI])
            ->get();

        $hasil = [];
        foreach ($baris as $b) {
            $hasil[(int) $b->id_customer] = self::nilai((int) $b->selesai, (int) $b->telat, (int) $b->batal, (int) $b->menunggak, (int) $b->denda);
        }

        return $hasil;
    }

    /**
     * Sewa terakhir (bukan batal) tiap customer, untuk saran isi otomatis.
     *
     * @return array<int, array{mobil: int, durasi: int}>
     */
    public static function sewaTerakhir(): array
    {
        return Sewa::tidakBatal()
            ->whereNotNull('id_customer')
            ->orderByDesc('tlg_sewa')->orderByDesc('jam_sewa')
            ->get(['id_customer', 'id_mobil', 'durasi_hari'])
            ->unique('id_customer')
            ->mapWithKeys(fn (Sewa $s) => [(int) $s->id_customer => ['mobil' => (int) $s->id_mobil, 'durasi' => (int) ($s->durasi_hari ?: 1)]])
            ->all();
    }

    /** Profil customer tanpa riwayat sama sekali. */
    public static function baru(): array
    {
        return self::nilai(0, 0, 0, 0, 0);
    }

    /** nada: bahaya | baik | netral. */
    public static function nilai(int $selesai, int $telat, int $batal, int $menunggak, int $denda): array
    {
        $c = config('rental');

        [$label, $nada, $catatan] = match (true) {
            $menunggak > 0 => ['Belum mengembalikan', 'bahaya', 'Masih membawa mobil yang sudah lewat batas kembali.'],
            $telat >= $c['profil_telat_kali'] || ($selesai >= 2 && $telat / $selesai * 100 >= $c['profil_telat_persen']) => ['Sering telat', 'bahaya', 'Pertimbangkan minta jaminan atau ingatkan jam kembali.'],
            $batal >= $c['profil_batal_kali'] && $batal >= $selesai => ['Sering batal', 'bahaya', 'Konfirmasi ulang sebelum hari pengambilan.'],
            $selesai === 0 => ['Baru', 'netral', 'Belum pernah menyelesaikan sewa. Cek identitas dengan teliti.'],
            $selesai >= $c['profil_min_langganan'] && $telat === 0 => ['Langganan', 'baik', 'Selalu tepat waktu.'],
            default => ['Reguler', 'netral', ''],
        };

        return compact('selesai', 'telat', 'batal', 'menunggak', 'denda', 'label', 'nada', 'catatan');
    }
}
