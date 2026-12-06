<?php

namespace App\Http\Controllers;

use App\Models\FotoKondisi;
use App\Models\Mobil;
use App\Models\PengingatEmail;
use App\Models\Sewa;
use App\Support\Aktivitas;
use App\Support\Pengingat;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PengembalianController extends Controller
{
    public function create(Sewa $sewa): View|RedirectResponse
    {
        if ($sewa->isDipesan()) {
            return redirect()->route('sewa.index', ['tab' => 'booking'])
                ->with('toast', ['type' => 'info', 'title' => 'Booking '.$sewa->id_sewa.' belum diserahkan', 'message' => 'Serahkan mobil terlebih dahulu.']);
        }
        if (! $sewa->isBerjalan()) {
            return redirect()->route('laporan.index')
                ->with('toast', ['type' => 'info', 'title' => 'Sewa '.$sewa->id_sewa.' sudah '.strtolower($sewa->statusLabel()).'.']);
        }

        return view('pengembalian.form', ['sewa' => $sewa->load(['customer', 'mobil', 'foto'])]);
    }

    public function store(Request $request, Sewa $sewa): RedirectResponse
    {
        $data = $request->validate([
            'tgl_pengembalian' => ['required', 'date', 'after_or_equal:'.$sewa->tlg_sewa->format('Y-m-d')],
            'jam_pengembalian' => ['required', 'date_format:H:i'],
            'bayar' => ['nullable', 'numeric', 'min:0'],
            'biaya_kerusakan' => ['nullable', 'integer', 'min:0'],
            'catatan_kembali' => ['nullable', 'string', 'max:255'],
            'foto' => ['nullable', 'array', 'max:12'],
            'foto.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
        ], [
            'foto.*.image' => 'File harus berupa gambar.',
            'tgl_pengembalian.after_or_equal' => 'Tanggal pengembalian tidak boleh sebelum tanggal sewa.',
        ]);

        $kerusakan = (int) ($data['biaya_kerusakan'] ?? 0);
        if ($kerusakan > 0 && blank($data['catatan_kembali'] ?? null)) {
            throw ValidationException::withMessages(['catatan_kembali' => 'Tuliskan kerusakan yang ditagih.']);
        }

        DB::transaction(function () use ($sewa, $data, $kerusakan) {
            $sewa = Sewa::lockForUpdate()->findOrFail($sewa->id_sewa);

            if (! $sewa->isBerjalan()) {
                throw ValidationException::withMessages(['tgl_pengembalian' => 'Sewa ini tidak sedang berjalan (status: '.$sewa->statusLabel().').']);
            }

            $dikembalikan = Carbon::parse($data['tgl_pengembalian'].' '.$data['jam_pengembalian']);
            if ($dikembalikan->lessThan($sewa->mulai())) {
                throw ValidationException::withMessages(['jam_pengembalian' => 'Waktu pengembalian tidak boleh sebelum waktu sewa.']);
            }

            // Denda selalu dihitung di server, tidak mempercayai angka dari browser.
            $denda = Sewa::hitungDenda((float) $sewa->harga, $sewa->batasKembali(), $dikembalikan)['denda'];
            $total = $sewa->biayaSewa() + $denda + $kerusakan;
            $sisa = max(0, $total - (int) $sewa->dp); // biaya sewa sudah dibayar di muka
            $bayar = isset($data['bayar']) ? (float) $data['bayar'] : $sisa;

            if ($bayar < $sisa) {
                throw ValidationException::withMessages([
                    'bayar' => 'Uang dibayar kurang dari sisa tagihan Rp '.number_format($sisa, 0, ',', '.').'.',
                ]);
            }

            $sewa->update([
                'tgl_pengembalian' => $data['tgl_pengembalian'],
                'jam_pengembalian' => $data['jam_pengembalian'],
                'denda' => $denda,
                'bayar' => $bayar,
                'uang_kembali' => $bayar - $sisa,
                'biaya_kerusakan' => $kerusakan,
                'catatan_kembali' => $data['catatan_kembali'] ?? null,
                'status' => Sewa::SELESAI,
            ]);

            $sewa->mobil?->update(['status' => Mobil::TERSEDIA]);
        });

        FotoKondisi::simpanBanyak($sewa, FotoKondisi::KEMBALI, $request->file('foto', []));

        $sewa->refresh();
        Aktivitas::catat('sewa_kembali', $sewa, SewaController::ringkas($sewa).' · total '.Aktivitas::rp($sewa->total()), array_filter([
            'Dikembalikan' => $sewa->tgl_pengembalian->format('d/m/Y').' '.substr((string) $sewa->jam_pengembalian, 0, 5),
            'Biaya sewa' => Aktivitas::rp($sewa->biayaSewa()),
            'Denda' => $sewa->denda > 0 ? Aktivitas::rp($sewa->denda) : null,
            'Kerusakan' => $sewa->biaya_kerusakan > 0 ? Aktivitas::rp($sewa->biaya_kerusakan).' ('.$sewa->catatan_kembali.')' : null,
            'Dibayar di muka' => $sewa->dp > 0 ? Aktivitas::rp($sewa->dp) : null,
            'Diterima' => $sewa->bayar > 0 ? Aktivitas::rp($sewa->bayar) : null,
            'Kembalian' => $sewa->uang_kembali > 0 ? Aktivitas::rp($sewa->uang_kembali) : null,
        ]));
        $email = Pengingat::kirim($sewa, PengingatEmail::NOTA);

        return redirect()->route('sewa.index')->with('toast', [
            'type' => $email === 'gagal' ? 'warning' : 'success',
            'title' => 'Mobil telah dikembalikan',
            'message' => $sewa->id_sewa.' · Total Rp '.number_format($sewa->total(), 0, ',', '.')
                .($sewa->dp > 0 ? ($sewa->bayar > 0 ? ' · Tagihan tambahan Rp '.number_format($sewa->sisaTagihan(), 0, ',', '.').' diterima' : ' · Tanpa tagihan tambahan') : '')
                .($sewa->uang_kembali > 0 ? ' · Kembalian Rp '.number_format($sewa->uang_kembali, 0, ',', '.') : '')
                .SewaController::keteranganEmail($email, $sewa),
            'action' => ['label' => 'Buka nota', 'url' => route('laporan.pdf', $sewa)],
            'duration' => 10000,
        ]);
    }
}
