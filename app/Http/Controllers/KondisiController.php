<?php

namespace App\Http\Controllers;

use App\Models\FotoKondisi;
use App\Models\Sewa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Foto & catatan kondisi mobil saat serah terima dan pengembalian. */
class KondisiController extends Controller
{
    public const MAKS_FOTO = 12;

    public function show(Sewa $sewa): View
    {
        $sewa->load(['customer', 'mobil', 'foto']);

        return view('sewa.kondisi', [
            'sewa' => $sewa,
            'foto' => $sewa->foto->groupBy('tahap'),
        ]);
    }

    public function store(Request $request, Sewa $sewa): RedirectResponse
    {
        abort_if($sewa->isBatal(), 403, 'Transaksi batal.');

        $data = $request->validate([
            'tahap' => ['required', Rule::in(array_keys(FotoKondisi::TAHAP))],
            'foto' => ['nullable', 'array', 'max:'.self::MAKS_FOTO],
            'foto.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], ['foto.max' => 'Maksimal '.self::MAKS_FOTO.' foto sekali unggah.', 'foto.*.image' => 'File harus berupa gambar.']);

        $jumlah = FotoKondisi::simpanBanyak($sewa, $data['tahap'], $request->file('foto', []));
        if ($request->has('catatan')) {
            $sewa->update([$data['tahap'] === FotoKondisi::SERAH ? 'catatan_serah' : 'catatan_kembali' => $data['catatan']]);
        }

        return back()->with('toast', ['type' => 'success', 'title' => 'Kondisi '.strtolower(FotoKondisi::TAHAP[$data['tahap']]).' disimpan',
            'message' => $jumlah ? $jumlah.' foto ditambahkan.' : 'Catatan diperbarui.']);
    }

    public function destroy(FotoKondisi $foto): RedirectResponse
    {
        $foto->hapusFile();
        $foto->delete();

        return back()->with('toast', ['type' => 'success', 'title' => 'Foto dihapus']);
    }
}
