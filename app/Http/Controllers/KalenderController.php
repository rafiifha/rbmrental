<?php

namespace App\Http\Controllers;

use App\Models\Mobil;
use App\Models\Sewa;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Jadwal pemakaian tiap mobil dalam rentang beberapa hari (tampilan timeline). */
class KalenderController extends Controller
{
    public const HARI = 14;

    public function __invoke(Request $request): View
    {
        $awal = ($request->date('mulai') ?? today()->subDay())->startOfDay();
        $akhir = $awal->copy()->addDays(self::HARI);
        $menitTotal = self::HARI * 1440;

        $mobils = Mobil::orderBy('merk')->get();

        $sewas = Sewa::with('customer')
            ->tidakBatal()
            ->whereDate('tlg_sewa', '<', $akhir)
            ->where(fn ($q) => $q
                ->whereDate('tgl_kembali', '>=', $awal)
                ->orWhere(fn ($q) => $q->aktif())                       // berjalan & terlambat tetap tampil
                ->orWhereDate('tgl_pengembalian', '>=', $awal))
            ->get();

        // Posisi bar dalam persen terhadap lebar timeline.
        $bars = $sewas->map(function (Sewa $s) use ($awal, $akhir, $menitTotal) {
            $mulai = $s->mulai()->max($awal);
            $selesai = $s->akhirPemakaian()->min($akhir);
            if ($selesai <= $awal || $mulai >= $akhir) {
                return null;
            }

            return [
                'sewa' => $s,
                'left' => $awal->diffInMinutes($mulai) / $menitTotal * 100,
                'width' => max(0.6, $mulai->diffInMinutes($selesai) / $menitTotal * 100),
                'potongKiri' => $s->mulai()->lt($awal),
                'potongKanan' => $s->akhirPemakaian()->gt($akhir),
            ];
        })->filter()->groupBy(fn ($b) => $b['sewa']->id_mobil);

        $hari = collect(range(0, self::HARI - 1))->map(fn ($i) => $awal->copy()->addDays($i));
        $posisiSekarang = now()->between($awal, $akhir) ? $awal->diffInMinutes(now()) / $menitTotal * 100 : null;

        // Utilisasi: persen waktu tiap mobil terpakai dalam rentang ini.
        $utilisasi = $mobils->mapWithKeys(fn ($m) => [
            $m->id_mobil => min(100, round(($bars[$m->id_mobil] ?? collect())->sum('width'))),
        ]);

        return view('kalender', compact('mobils', 'bars', 'hari', 'awal', 'akhir', 'posisiSekarang', 'utilisasi'));
    }
}
