<?php

namespace App\Http\Controllers;

use App\Models\Mobil;
use App\Models\Sewa;
use App\Support\Statistik;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $aktif = Sewa::with(['customer', 'mobil'])->aktif()->orderBy('tgl_kembali')->orderBy('jam_kembali')->get();


        return view('dashboard', [
            'totalMobil' => Mobil::count(),
            'mobilTersedia' => Mobil::tersedia()->count(),
            'sewaAktif' => $aktif->count(),
            'terlambat' => $aktif->filter->terlambat()->count(),
            'pendapatan' => Statistik::perkiraanBulanIni(),
            'hariIni' => Statistik::hariIni(),
            'jatuhTempo' => $aktif->take(6),
            'booking' => Sewa::with(['customer', 'mobil'])->dipesan()->orderBy('tlg_sewa')->orderBy('jam_sewa')->limit(5)->get(),
            'jumlahBooking' => Sewa::dipesan()->count(),
            'grafik' => LaporanController::pendapatanBulanan(6),
            'pemakaian' => Statistik::pemakaianMobil(30),
            'polaHari' => Statistik::polaHari(),
            'perluServis' => count(\App\Support\Servis::perluServis()),
        ]);
    }
}
