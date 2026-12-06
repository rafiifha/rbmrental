<?php

namespace App\Http\Controllers;

use App\Models\Sewa;
use App\Support\NotaPdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $this->filter($request);
        $query = $this->query($filter);

        // Transaksi batal tidak dihitung sebagai pendapatan.
        $ringkasan = (clone $query)->tidakBatal()->toBase()->selectRaw(
            'COUNT(*) AS jumlah, COALESCE(SUM(COALESCE(subtotal, harga)), 0) AS sewa, COALESCE(SUM(denda), 0) AS denda, COALESCE(SUM(COALESCE(biaya_kerusakan, 0)), 0) AS kerusakan'
        )->first();

        $sewas = $query->orderByDesc('tlg_sewa')->orderByDesc('id_sewa')->paginate(20)->withQueryString();

        return view('laporan.index', compact('sewas', 'ringkasan') + $filter);
    }

    /** Unduh laporan sesuai filter sebagai CSV (bisa dibuka di Excel). */
    public function csv(Request $request): StreamedResponse
    {
        $rows = $this->query($this->filter($request))->orderBy('tlg_sewa')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['ID Sewa', 'Customer', 'Mobil', 'No Plat', 'Tgl Sewa', 'Batas Kembali', 'Dikembalikan',
                'Durasi (hari)', 'Harga/hari', 'Biaya Sewa', 'Denda', 'Biaya Kerusakan', 'Total', 'Dibayar di Muka', 'Status Bayar', 'Status'], ';');
            foreach ($rows as $s) {
                fputcsv($out, [
                    $s->id_sewa, $s->customer->nama_customer ?? '', $s->mobil->merk ?? '', $s->mobil->no_plat ?? '',
                    $s->mulai()->format('Y-m-d H:i'), $s->batasKembali()->format('Y-m-d H:i'),
                    $s->tgl_pengembalian ? $s->tgl_pengembalian->format('Y-m-d').' '.substr((string) $s->jam_pengembalian, 0, 5) : '',
                    $s->durasi_hari, $s->harga, $s->biayaSewa(), $s->denda, $s->biaya_kerusakan, $s->total(), $s->dp, $s->isBatal() ? '' : $s->statusBayar(), $s->statusLabel(),
                ], ';');
            }
            fclose($out);
        }, 'laporan-sewa-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function pdf(Sewa $sewa): Response
    {
        abort_unless($sewa->isSelesai(), 403, 'Nota hanya tersedia untuk transaksi yang sudah selesai.');

        return response(NotaPdf::buat($sewa->load(['customer', 'mobil'])), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Nota_'.$sewa->id_sewa.'.pdf"',
        ]);
    }

    public static function cari(Builder $query, string $search): Builder
    {
        return $query->where(fn ($q) => $q
            ->where('id_sewa', 'like', "%{$search}%")
            ->orWhereHas('customer', fn ($c) => $c->where('nama_customer', 'like', "%{$search}%"))
            ->orWhereHas('mobil', fn ($m) => $m->where('merk', 'like', "%{$search}%")
                ->orWhere('no_plat', 'like', "%{$search}%")));
    }

    private function filter(Request $request): array
    {
        return [
            'search' => trim((string) $request->query('search')),
            'status' => (string) $request->query('status'),
            'dari' => $request->date('dari')?->format('Y-m-d'),
            'sampai' => $request->date('sampai')?->format('Y-m-d'),
        ];
    }

    private function query(array $f): Builder
    {
        return Sewa::with(['customer', 'mobil'])
            ->when($f['status'] === Sewa::SELESAI, fn ($q) => $q->selesai())
            ->when($f['status'] === Sewa::TIDAK_SELESAI, fn ($q) => $q->aktif())
            ->when($f['status'] === Sewa::DIPESAN, fn ($q) => $q->dipesan())
            ->when($f['status'] === Sewa::BATAL, fn ($q) => $q->where('status', Sewa::BATAL))
            ->when($f['dari'], fn ($q, $d) => $q->whereDate('tlg_sewa', '>=', $d))
            ->when($f['sampai'], fn ($q, $d) => $q->whereDate('tlg_sewa', '<=', $d))
            ->when($f['search'] !== '', fn ($q) => self::cari($q, $f['search']));
    }

    /** Pendapatan transaksi selesai per bulan (dipakai dashboard). */
    public static function pendapatanBulanan(int $bulan = 6): array
    {
        $awal = now()->startOfMonth()->subMonths($bulan - 1);

        $data = Sewa::selesai()
            ->whereDate('tgl_pengembalian', '>=', $awal)
            ->toBase()
            ->selectRaw("DATE_FORMAT(tgl_pengembalian, '%Y-%m') AS bulan, SUM(COALESCE(subtotal, harga) + denda + COALESCE(biaya_kerusakan, 0)) AS total")
            ->groupBy(DB::raw("DATE_FORMAT(tgl_pengembalian, '%Y-%m')"))
            ->pluck('total', 'bulan');

        $hasil = [];
        for ($i = 0; $i < $bulan; $i++) {
            $b = $awal->copy()->addMonths($i);
            $hasil[] = ['label' => $b->translatedFormat('M'), 'tahun' => $b->format('Y'), 'total' => (float) ($data[$b->format('Y-m')] ?? 0)];
        }

        return $hasil;
    }
}
