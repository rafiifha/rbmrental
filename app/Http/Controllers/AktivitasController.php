<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\Petugas;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Jejak aktivitas petugas (khusus admin). */
class AktivitasController extends Controller
{
    /** Kelompok filter: label => daftar aksi. */
    public const KELOMPOK = [
        'sewa' => ['Sewa & booking', ['sewa_buat', 'booking_buat', 'sewa_ubah', 'sewa_serah', 'sewa_batal', 'sewa_kembali', 'sewa_hapus']],
        'uang' => ['Pembayaran & DP', ['sewa_kembali', 'sewa_ubah', 'sewa_batal', 'sewa_hapus']],
        'hapus' => ['Penghapusan & pembatalan', ['sewa_hapus', 'sewa_batal', 'customer_hapus', 'mobil_hapus', 'petugas_hapus']],
        'customer' => ['Customer & blacklist', ['customer_buat', 'customer_ubah', 'customer_hapus', 'blacklist', 'blacklist_cabut']],
        'mobil' => ['Mobil & servis', ['mobil_buat', 'mobil_ubah', 'mobil_hapus', 'mobil_servis']],
        'akun' => ['Akun & login', ['petugas_buat', 'petugas_hapus', 'petugas_peran', 'login', 'login_gagal']],
    ];

    public function __invoke(Request $request): View
    {
        $f = $request->validate([
            'petugas' => ['nullable', 'integer'],
            'jenis' => ['nullable', Rule::in(array_keys(self::KELOMPOK))],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim((string) ($f['search'] ?? ''));

        $log = LogAktivitas::query()
            ->when($f['petugas'] ?? null, fn ($q, $id) => $q->where('id_petugas', $id))
            ->when($f['jenis'] ?? null, function ($q, $jenis) {
                $q->whereIn('aksi', self::KELOMPOK[$jenis][1]);
                // "Pembayaran & DP": ubah sewa hanya yang menyentuh DP/biaya.
                if ($jenis === 'uang') {
                    $q->where(fn ($q) => $q->where('aksi', '!=', 'sewa_ubah')
                        ->orWhere('keterangan', 'like', '%DP%')->orWhere('keterangan', 'like', '%Biaya%'));
                }
            })
            ->when($f['dari'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', $d.' 00:00:00'))
            ->when($f['sampai'] ?? null, fn ($q, $d) => $q->where('created_at', '<=', $d.' 23:59:59'))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('subjek_id', $search)
                ->orWhere('keterangan', 'like', "%{$search}%")))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('aktivitas.index', [
            'log' => $log,
            'filter' => [...$f, 'search' => $search],
            'petugas' => Petugas::orderBy('nama_petugas')->get(['id_petugas', 'nama_petugas']),
            'kelompok' => self::KELOMPOK,
        ]);
    }
}
