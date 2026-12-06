<?php

namespace App\Http\Controllers;

use App\Models\Mobil;
use App\Support\Aktivitas;
use App\Support\Servis;
use App\Support\Upload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MobilController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $status = (string) $request->query('status');

        $mobils = Mobil::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('merk', 'like', "%{$search}%")
                ->orWhere('no_plat', 'like', "%{$search}%")
                ->orWhere('warna', 'like', "%{$search}%")))
            ->when(in_array($status, [Mobil::TERSEDIA, Mobil::DISEWA], true),
                fn ($q) => $q->whereRaw('LOWER(status) = ?', [strtolower($status)]))
            ->when($status === 'servis', fn ($q) => $q->whereIn('id_mobil', Servis::perluServis()))
            ->with(['sewa' => fn ($q) => $q->dipesan()->orderBy('tlg_sewa')->orderBy('jam_sewa')])
            ->orderBy('id_mobil')
            ->paginate(15)
            ->withQueryString();

        $servis = Servis::status($mobils->pluck('id_mobil')->all());
        $jumlahServis = count(Servis::perluServis());

        return view('mobil.index', compact('mobils', 'search', 'status', 'servis', 'jumlahServis'));
    }

    /** Catat servis selesai: penghitung jadwal servis mulai dari nol lagi. */
    public function servis(Request $request, Mobil $mobil): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'catatan' => ['nullable', 'string', 'max:200'],
            'biaya' => ['nullable', 'integer', 'min:0'],
        ], ['tanggal.before_or_equal' => 'Tanggal servis tidak boleh di masa depan.']);

        $mobil->servis()->create([...$data, 'biaya' => $data['biaya'] ?? 0]);
        Aktivitas::catat('mobil_servis', $mobil, $mobil->merk.' ('.$mobil->no_plat.')'.(! empty($data['catatan']) ? ': '.$data['catatan'] : ''), array_filter([
            'Tanggal' => $data['tanggal'], 'Biaya' => ($data['biaya'] ?? 0) > 0 ? Aktivitas::rp($data['biaya']) : null,
        ]));

        // Mobil yang ditahan manual untuk servis (status Disewa tanpa sewa berjalan) dibuka lagi.
        $dibuka = ! $mobil->isTersedia() && ! $mobil->sewa()->aktif()->exists();
        if ($dibuka) {
            $mobil->update(['status' => Mobil::TERSEDIA]);
        }

        return back()->with('success', 'Servis '.$mobil->merk.' ('.$mobil->no_plat.') dicatat'.($dibuka ? ' dan mobil kembali tersedia.' : '.'));
    }

    public function create(): View
    {
        return view('mobil.form', ['mobil' => new Mobil]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $mobil = new Mobil([...$data, 'status' => Mobil::TERSEDIA, 'gambar' => '']);
        $mobil->save();

        $mobil->update([
            'gambar' => Upload::simpan($request->file('gambar'), Mobil::UPLOAD_DIR, $mobil->id_mobil.'_'.now()->format('YmdHis')),
        ]);

        Aktivitas::catat('mobil_buat', $mobil, $mobil->merk.' ('.$mobil->no_plat.') · '.Aktivitas::rp($mobil->harga).'/hari');

        return redirect()->route('mobil.index')->with('success', 'Data mobil berhasil ditambahkan.');
    }

    public function edit(Mobil $mobil): View
    {
        return view('mobil.form', compact('mobil'));
    }

    public function update(Request $request, Mobil $mobil): RedirectResponse
    {
        $data = $this->validated($request, $mobil);

        // Status hanya boleh diubah manual (mis. mobil sedang servis) jika tidak ada sewa aktif;
        // selama ada sewa aktif, status dikendalikan oleh proses sewa/pengembalian.
        $status = $request->validate(['status' => ['nullable', Rule::in([Mobil::TERSEDIA, Mobil::DISEWA])]])['status'] ?? null;
        if ($status && ! $mobil->sewa()->aktif()->exists()) {
            $data['status'] = $status;
        }

        if ($request->hasFile('gambar')) {
            $lama = $mobil->gambar;
            $data['gambar'] = Upload::simpan($request->file('gambar'), Mobil::UPLOAD_DIR, $mobil->id_mobil.'_'.now()->format('YmdHis'));
            Upload::hapus(Mobil::UPLOAD_DIR, $lama);
        }

        $label = ['merk' => 'Merk', 'no_plat' => 'Plat', 'warna' => 'Warna', 'tahun' => 'Tahun', 'harga' => 'Harga/hari', 'status' => 'Status'];
        $beda = Aktivitas::beda($mobil->only(array_keys($label)), [...$mobil->only(array_keys($label)), ...$data], $label, ['harga' => fn ($v) => Aktivitas::rp($v)]);
        if ($request->hasFile('gambar')) {
            $beda['Gambar'] = ['lama', 'baru'];
        }

        $mobil->update($data);

        if ($beda) {
            Aktivitas::catat('mobil_ubah', $mobil, $mobil->merk.' ('.$mobil->no_plat.') diubah: '.implode(', ', array_keys($beda)), $beda);
        }

        return redirect()->route('mobil.index')->with('success', 'Data mobil berhasil diperbarui.');
    }

    public function destroy(Mobil $mobil): RedirectResponse
    {
        if ($mobil->sewa()->exists()) {
            return back()->with('error', 'Mobil sudah punya riwayat sewa sehingga tidak bisa dihapus (riwayat transaksi akan ikut terhapus).');
        }

        Upload::hapus(Mobil::UPLOAD_DIR, $mobil->gambar);
        $mobil->delete();
        Aktivitas::catat('mobil_hapus', $mobil, $mobil->merk.' ('.$mobil->no_plat.')');

        return redirect()->route('mobil.index')->with('success', 'Data mobil berhasil dihapus.');
    }

    public function cekPlat(Request $request): JsonResponse
    {
        $exists = Mobil::where('no_plat', (string) $request->query('no_plat'))
            ->when($request->query('kecuali'), fn ($q, $id) => $q->where('id_mobil', '!=', $id))
            ->exists();

        return response()->json(['exists' => $exists]);
    }

    private function validated(Request $request, ?Mobil $mobil = null): array
    {
        $request->merge(['no_plat' => strtoupper(preg_replace('/\s+/', ' ', trim((string) $request->input('no_plat'))))]);

        $tahunIni = (int) date('Y');

        return $request->validate([
            'merk' => ['required', 'string', 'max:50'],
            'no_plat' => [
                'required', 'max:11', 'regex:/^[A-Z]{1,2} [0-9]{1,4}( [A-Z]{1,3})?$/',
                Rule::unique('mobil', 'no_plat')->ignore($mobil?->id_mobil, 'id_mobil'),
            ],
            'warna' => ['required', 'string', 'max:15'],
            'tahun' => ['required', 'integer', 'between:'.($tahunIni - 30).','.($tahunIni + 1)],
            'harga' => ['required', 'integer', 'min:1'],
            'gambar' => [$mobil ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:4096'],
        ], [
            'no_plat.regex' => 'Format no plat tidak valid, contoh: D 1234 ABC.',
            'no_plat.unique' => 'No plat sudah terdaftar.',
        ]);
    }
}
