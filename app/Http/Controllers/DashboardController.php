<?php

namespace App\Http\Controllers;

use App\Models\Mobil;
use App\Models\Sewa;
use App\Support\Servis;
use App\Support\Statistik;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $aktif = Sewa::with(['customer', 'mobil'])->aktif()->orderBy('tgl_kembali')->orderBy('jam_kembali')->get();

        return view('dashboard', [
            'armada' => $this->armada($aktif),
            'sewaAktif' => $aktif->count(),
            'pendapatan' => Statistik::perkiraanBulanIni(),
            'hariIni' => Statistik::hariIni(),
            'jatuhTempo' => $aktif->take(6),
            'booking' => Sewa::with(['customer', 'mobil'])->dipesan()->orderBy('tlg_sewa')->orderBy('jam_sewa')->limit(6)->get(),
            'jumlahBooking' => Sewa::dipesan()->count(),
            'grafik' => LaporanController::pendapatanBulanan(12),
            'pemakaian' => Statistik::pemakaianMobil(30),
            'polaHari' => Statistik::polaHari(),
            'perluServis' => count(Servis::perluServis()),
        ]);
    }

    /**
     * Keadaan tiap mobil saat ini untuk papan armada.
     *
     * @param  Collection<int, Sewa>  $aktif
     * @return array<int, array<string, mixed>>
     */
    private function armada(Collection $aktif): array
    {
        $sewa = $aktif->keyBy('id_mobil');

        return Mobil::orderBy('merk')->get()->map(function (Mobil $m) use ($sewa) {
            $s = $sewa->get($m->id_mobil);
            $nama = $s?->customer->nama_customer ?? 'customer';
            $harga = 'Rp '.number_format($m->harga, 0, ',', '.');

            [$status, $singkat, $detail, $aksi, $url] = match (true) {
                (bool) $s?->terlambat() => [
                    'terlambat', 'Telat '.$s->batasKembali()->diffForHumans(null, true),
                    "Dibawa {$nama}, seharusnya kembali ".$s->batasKembali()->translatedFormat('d M, H:i').'.',
                    'Proses pengembalian', route('pengembalian.create', $s),
                ],
                $s !== null => [
                    'disewa', 'Kembali '.$s->batasKembali()->translatedFormat('d M'),
                    "Dibawa {$nama}, kembali ".$s->batasKembali()->translatedFormat('d M, H:i').'.',
                    'Proses pengembalian', route('pengembalian.create', $s),
                ],
                $m->isTersedia() => ['siap', $harga, $harga.' per hari.', 'Sewakan', route('sewa.create', ['mobil' => $m->id_mobil])],
                default => ['ditahan', 'Ditahan', 'Ditahan, tidak sedang disewa (mis. servis).', 'Ubah status', route('mobil.edit', $m)],
            };

            return [
                'id' => $m->id_mobil, 'merk' => $m->merk, 'plat' => $m->no_plat, 'img' => $m->gambarUrl(),
                'status' => $status, 'singkat' => $singkat, 'detail' => $detail, 'aksi' => $aksi, 'url' => $url,
            ];
        })->all();
    }
}
