<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Mobil;
use App\Models\PengingatEmail;
use App\Models\Sewa;
use App\Support\Aktivitas;
use App\Support\Diskon;
use App\Support\Ketersediaan;
use App\Support\Pengingat;
use App\Support\ProfilCustomer;
use App\Support\Servis;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SewaController extends Controller
{
    public const TAB = ['berjalan', 'booking', 'terlambat'];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $tab = in_array($request->query('tab'), self::TAB, true) ? $request->query('tab') : 'berjalan';
        $sekarang = now()->format('Y-m-d H:i:s');

        $sewas = Sewa::with(['customer', 'mobil', 'pengingat'])
            ->when($tab === 'booking', fn ($q) => $q->dipesan()->orderBy('tlg_sewa')->orderBy('jam_sewa'))
            ->when($tab !== 'booking', fn ($q) => $q->aktif()->orderBy('tgl_kembali')->orderBy('jam_kembali'))
            ->when($tab === 'terlambat', fn ($q) => $q->whereRaw(
                "TIMESTAMP(tgl_kembali, COALESCE(jam_kembali, '00:00:00')) < ?", [$sekarang]
            ))
            ->when($search !== '', fn ($q) => LaporanController::cari($q, $search))
            ->paginate(15)
            ->withQueryString();

        $jumlah = [
            'berjalan' => Sewa::aktif()->count(),
            'booking' => Sewa::dipesan()->count(),
            'terlambat' => Sewa::aktif()->whereRaw("TIMESTAMP(tgl_kembali, COALESCE(jam_kembali, '00:00:00')) < ?", [$sekarang])->count(),
        ];

        return view('sewa.index', compact('sewas', 'search', 'tab', 'jumlah'));
    }

    public function create(Request $request): View
    {
        // Prefill dari kalender (?mobil=&tanggal=) atau default: sekarang, dibulatkan ke 15 menit.
        $mulai = $request->date('tanggal')
            ? $request->date('tanggal')->setTime(9, 0)
            : now()->addMinutes(15 - now()->minute % 15)->second(0);
        if ($mulai->isPast() && $request->date('tanggal')) {
            $mulai = now()->addMinutes(15 - now()->minute % 15)->second(0);
        }

        return view('sewa.form', [
            'sewa' => new Sewa([
                'id_sewa' => Sewa::nextId(),
                'id_mobil' => $request->integer('mobil') ?: null,
                'tlg_sewa' => $mulai,
                'jam_sewa' => $mulai->format('H:i'),
                'tgl_kembali' => $mulai->copy()->addDay(),
                'jam_kembali' => $mulai->format('H:i'),
            ]),
            'mobils' => Mobil::orderBy('merk')->get(),
            'customers' => Customer::orderBy('nama_customer')->get(),
            'profil' => ProfilCustomer::untuk(),
            'terakhir' => ProfilCustomer::sewaTerakhir(),
            'servis' => Servis::status(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $this->pastikanBukanBlacklist((int) $data['id_customer']);
        $booking = $this->modeBooking($request, $data);

        $sewa = DB::transaction(function () use ($data, $booking) {
            $mobil = Mobil::lockForUpdate()->findOrFail($data['id_mobil']);
            $this->pastikanTersedia($data);

            $biaya = $this->biaya($data, $mobil->harga, (int) $data['id_customer']);
            $bayar = $this->pembayaran($data, $biaya, 0);

            $sewa = Sewa::create([
                ...Arr::except($data, 'bayar_awal'),
                ...$biaya,
                'dp' => $bayar['dp'],
                'id_sewa' => Sewa::nextId(),
                'status' => $booking ? Sewa::DIPESAN : Sewa::TIDAK_SELESAI,
            ]);

            if (! $booking) {
                $mobil->update(['status' => Mobil::DISEWA]);
            }

            return [$sewa, $bayar];
        });
        [$sewa, $bayar] = $sewa;

        Aktivitas::catat($booking ? 'booking_buat' : 'sewa_buat', $sewa, self::ringkas($sewa->load(['mobil', 'customer'])), [
            'Mulai' => $sewa->mulai()->format('d/m/Y H:i'), 'Kembali' => $sewa->batasKembali()->format('d/m/Y H:i'),
            'Biaya' => Aktivitas::rp($sewa->subtotal), 'Dibayar' => Aktivitas::rp($sewa->dp),
            ...($bayar['kembalian'] > 0 ? ['Kembalian' => Aktivitas::rp($bayar['kembalian'])] : []),
        ]);

        $email = $booking ? Pengingat::kirim($sewa, PengingatEmail::KONFIRMASI) : null;

        return redirect()->route('sewa.index', ['tab' => $booking ? 'booking' : null])->with('toast', [
            'type' => $email === 'gagal' ? 'warning' : 'success',
            'title' => $booking ? 'Booking '.$sewa->id_sewa.' tersimpan' : 'Sewa '.$sewa->id_sewa.' dimulai',
            'message' => ($booking ? 'Diambil '.$sewa->mulai()->translatedFormat('l, d M H:i').' · ' : '')
                .$sewa->durasi_hari.' hari · Rp '.number_format($sewa->subtotal, 0, ',', '.')
                .($sewa->diskon > 0 ? ' (diskon '.$sewa->ket_diskon.')' : '').' lunas'
                .($bayar['kembalian'] > 0 ? ' · Kembalian Rp '.number_format($bayar['kembalian'], 0, ',', '.') : '')
                .self::keteranganEmail($email, $sewa),
            ...($booking ? [] : ['action' => ['label' => 'Foto kondisi', 'url' => route('kondisi.show', $sewa)], 'duration' => 10000]),
        ]);
    }

    public function edit(Sewa $sewa): View|RedirectResponse
    {
        if (! $sewa->isDipesan() && ! $sewa->isBerjalan()) {
            return redirect()->route('laporan.index')->with('toast', ['type' => 'error', 'title' => 'Transaksi yang sudah '.strtolower($sewa->statusLabel()).' tidak bisa diubah.']);
        }

        return view('sewa.form', [
            'sewa' => $sewa,
            'mobils' => Mobil::orderBy('merk')->get(),
            'customers' => Customer::orderBy('nama_customer')->get(),
            'profil' => ProfilCustomer::untuk(),
            'servis' => Servis::status(),
        ]);
    }

    public function update(Request $request, Sewa $sewa): RedirectResponse
    {
        if (! $sewa->isDipesan() && ! $sewa->isBerjalan()) {
            return redirect()->route('laporan.index')->with('toast', ['type' => 'error', 'title' => 'Transaksi ini tidak bisa diubah.']);
        }

        $data = $this->validated($request);
        if ((int) $data['id_customer'] !== (int) $sewa->id_customer) {
            $this->pastikanBukanBlacklist((int) $data['id_customer']);
        }
        $sebelum = self::jejak($sewa->load(['mobil', 'customer']));

        $bayar = DB::transaction(function () use ($data, $sewa) {
            $baru = Mobil::lockForUpdate()->findOrFail($data['id_mobil']);
            $this->pastikanTersedia($data, $sewa->id_sewa);

            $gantiMobil = (int) $data['id_mobil'] !== (int) $sewa->id_mobil;
            if ($gantiMobil && $sewa->isBerjalan()) {
                $sewa->mobil?->update(['status' => Mobil::TERSEDIA]);
                $baru->update(['status' => Mobil::DISEWA]);
            }

            $biaya = $this->biaya($data, $gantiMobil ? $baru->harga : $sewa->harga, (int) $data['id_customer']);
            $bayar = $this->pembayaran($data, $biaya, (int) $sewa->dp);
            $sewa->update([...Arr::except($data, 'bayar_awal'), ...$biaya, 'dp' => $bayar['dp']]);

            return $bayar;
        });

        $sewa->refresh()->load(['mobil', 'customer']);
        if ($beda = Aktivitas::beda($sebelum, self::jejak($sewa), array_combine(array_keys($sebelum), array_keys($sebelum)))) {
            Aktivitas::catat('sewa_ubah', $sewa, $sewa->id_sewa.' diubah: '.implode(', ', array_keys($beda)), [
                ...$beda,
                ...($bayar['tambahan'] > 0 ? ['Tambahan dibayar' => Aktivitas::rp($bayar['tambahan'])] : []),
                ...($bayar['dikembalikan'] > 0 ? ['Dikembalikan ke customer' => Aktivitas::rp($bayar['dikembalikan'])] : []),
            ]);
        }

        $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');

        return redirect()->route('sewa.index', ['tab' => $sewa->isDipesan() ? 'booking' : null])
            ->with('toast', ['type' => $bayar['dikembalikan'] > 0 ? 'warning' : 'success', 'title' => $sewa->id_sewa.' diperbarui',
                'message' => 'Kembali '.$sewa->batasKembali()->translatedFormat('D, d M H:i').' · '.$sewa->durasi_hari.' hari · '.$rp($sewa->subtotal)
                    .($bayar['tambahan'] > 0 ? ' · Tambahan '.$rp($bayar['tambahan']).' diterima' : '')
                    .($bayar['kembalian'] > 0 ? ' · Kembalian '.$rp($bayar['kembalian']) : '')
                    .($bayar['dikembalikan'] > 0 ? ' · Kembalikan kelebihan '.$rp($bayar['dikembalikan']).' ke customer' : ''),
                ...($bayar['dikembalikan'] > 0 ? ['duration' => 10000] : [])]);
    }

    /** Booking -> berjalan: mobil diserahkan ke customer. */
    public function serahkan(Sewa $sewa): RedirectResponse
    {
        if (! $sewa->isDipesan()) {
            return back()->with('toast', ['type' => 'error', 'title' => 'Hanya booking yang bisa diserahkan.']);
        }
        if ($sewa->customer?->blacklist) {
            return back()->with('toast', ['type' => 'error', 'title' => ($sewa->customer->nama_customer).' ada di blacklist',
                'message' => 'Mobil tidak bisa diserahkan. Alasan: '.$sewa->customer->alasan_blacklist.'. Batalkan booking ini atau minta admin mencabut blacklist.',
                'duration' => 12000]);
        }

        DB::transaction(function () use ($sewa) {
            $mobil = Mobil::lockForUpdate()->findOrFail($sewa->id_mobil);

            $dipakai = Sewa::aktif()->where('id_mobil', $mobil->id_mobil)->first();
            if ($dipakai) {
                throw ValidationException::withMessages([
                    'serahkan' => "{$mobil->merk} masih dibawa customer lain ({$dipakai->id_sewa}). Proses pengembaliannya dulu.",
                ]);
            }

            $sewa->update(['status' => Sewa::TIDAK_SELESAI]);
            $mobil->update(['status' => Mobil::DISEWA]);
        });

        Aktivitas::catat('sewa_serah', $sewa, self::ringkas($sewa));

        return redirect()->route('sewa.index')->with('toast', [
            'type' => 'success',
            'title' => 'Mobil diserahkan',
            'message' => $sewa->mobil?->merk.' kepada '.($sewa->customer->nama_customer ?? '-').' · kembali '.$sewa->batasKembali()->translatedFormat('d M H:i'),
            'action' => ['label' => 'Foto kondisi', 'url' => route('kondisi.show', $sewa)],
            'duration' => 10000,
        ]);
    }

    /** Batalkan booking atau sewa berjalan. Riwayat tetap tersimpan dengan status Batal. */
    public function batal(Sewa $sewa): RedirectResponse
    {
        if (! $sewa->isDipesan() && ! $sewa->isBerjalan()) {
            return back()->with('toast', ['type' => 'error', 'title' => 'Transaksi ini tidak bisa dibatalkan.']);
        }

        DB::transaction(function () use ($sewa) {
            if ($sewa->isBerjalan()) {
                $sewa->mobil?->update(['status' => Mobil::TERSEDIA]);
            }
            $sewa->update(['status' => Sewa::BATAL]);
        });

        Aktivitas::catat('sewa_batal', $sewa, self::ringkas($sewa), $sewa->dp > 0 ? ['Sudah dibayar' => Aktivitas::rp($sewa->dp)] : []);

        return back()->with('toast', ['type' => 'info', 'title' => $sewa->id_sewa.' dibatalkan',
            'message' => 'Tetap tercatat di Laporan dengan status Batal.'
                .($sewa->dp > 0 ? ' Customer sudah membayar Rp '.number_format($sewa->dp, 0, ',', '.').'; kembalikan bila perlu.' : ''),
            ...($sewa->dp > 0 ? ['duration' => 10000] : [])]);
    }

    /** Kirim ulang email yang relevan dengan kondisi sewa saat ini (tombol manual). */
    public function kirimEmail(Sewa $sewa): RedirectResponse
    {
        $jenis = Pengingat::jenisSaatIni($sewa);
        if (! $jenis) {
            return back()->with('toast', ['type' => 'error', 'title' => 'Tidak ada email untuk transaksi '.strtolower($sewa->statusLabel()).'.']);
        }

        $status = Pengingat::kirim($sewa, $jenis, paksa: true);
        $label = PengingatEmail::LABEL[$jenis];

        return back()->with('toast', match ($status) {
            'terkirim' => ['type' => 'success', 'title' => $label.' terkirim', 'message' => 'Ke '.$sewa->customer->email],
            'tanpa_email' => ['type' => 'warning', 'title' => 'Customer belum punya email', 'message' => 'Tambahkan email di data customer '.($sewa->customer->nama_customer ?? '').'.'],
            default => ['type' => 'error', 'title' => 'Email gagal dikirim', 'message' => 'Periksa pengaturan email di menu Petugas.'],
        });
    }

    public static function keteranganEmail(?string $status, Sewa $sewa): string
    {
        return match ($status) {
            'terkirim' => ' · Email terkirim ke '.$sewa->customer?->email,
            'gagal' => ' · Email GAGAL dikirim, cek pengaturan email',
            'tanpa_email' => ' · Customer tanpa email',
            default => '',
        };
    }

    /** Hapus permanen (dari Laporan). */
    public function destroy(Sewa $sewa): RedirectResponse
    {
        Aktivitas::catat('sewa_hapus', $sewa, self::ringkas($sewa).' · status '.$sewa->statusLabel(), [
            'Periode' => $sewa->mulai()->format('d/m/Y H:i').' – '.$sewa->batasKembali()->format('d/m/Y H:i'),
            'Total' => Aktivitas::rp($sewa->total()), 'DP' => Aktivitas::rp($sewa->dp), 'Dibayar' => Aktivitas::rp($sewa->bayar),
        ]);

        DB::transaction(function () use ($sewa) {
            if ($sewa->isBerjalan()) {
                $sewa->mobil?->update(['status' => Mobil::TERSEDIA]);
            }
            PengingatEmail::where('id_sewa', $sewa->id_sewa)->delete();
            $sewa->foto->each(fn ($f) => $f->hapusFile());
            $sewa->foto()->delete();
            $sewa->delete();
        });

        return back()->with('toast', ['type' => 'success', 'title' => 'Transaksi '.$sewa->id_sewa.' dihapus']);
    }

    /** Pratinjau ketersediaan untuk form: mobil & customer yang bentrok pada periode tertentu. */
    public function ketersediaan(Request $request): JsonResponse
    {
        $request->validate([
            'mulai' => ['required', 'date'],
            'selesai' => ['required', 'date', 'after:mulai'],
        ]);

        $mulai = Carbon::parse($request->query('mulai'));
        $selesai = Carbon::parse($request->query('selesai'));
        $kecuali = $request->query('kecuali');

        $mobil = Ketersediaan::mobilBentrok($mulai, $selesai, $kecuali);

        return response()->json([
            'mobil' => (object) $mobil,
            // Untuk mobil yang bentrok: jam mulai terdekat dengan durasi sama yang masih kosong.
            'kosong' => (object) Ketersediaan::kosongBerikutnya(array_keys($mobil), $mulai, $selesai, $kecuali),
            'customer' => (object) Ketersediaan::customerBentrok($mulai, $selesai, $kecuali),
        ]);
    }

    // ------------------------------------------------------------------

    private function pastikanTersedia(array $data, ?string $kecuali = null): void
    {
        [$mulai, $selesai] = $this->periode($data);

        if ($alasan = Ketersediaan::mobilBentrok($mulai, $selesai, $kecuali)[$data['id_mobil']] ?? null) {
            throw ValidationException::withMessages(['id_mobil' => 'Mobil tidak tersedia: '.$alasan.'.']);
        }
        if ($alasan = Ketersediaan::customerBentrok($mulai, $selesai, $kecuali)[$data['id_customer']] ?? null) {
            throw ValidationException::withMessages(['id_customer' => 'Customer bentrok jadwal: '.$alasan.'.']);
        }
    }

    /** Menentukan apakah sewa baru berupa booking (mobil belum diserahkan). */
    private function modeBooking(Request $request, array $data): bool
    {
        [$mulai] = $this->periode($data);
        $batasLangsung = now()->addMinutes(config('rental.serah_terima_menit'));

        if ($request->input('mode') === 'booking') {
            if ($mulai->lessThanOrEqualTo(now())) {
                throw ValidationException::withMessages(['tlg_sewa' => 'Booking harus dimulai di waktu mendatang.']);
            }

            return true;
        }

        if ($mulai->greaterThan($batasLangsung)) {
            throw ValidationException::withMessages([
                'tlg_sewa' => 'Sewa langsung harus dimulai paling lambat '.config('rental.serah_terima_menit').' menit dari sekarang. Untuk jadwal mendatang pilih "Booking".',
            ]);
        }

        return false;
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function periode(array $data): array
    {
        return [
            Carbon::parse($data['tlg_sewa'].' '.$data['jam_sewa']),
            Carbon::parse($data['tgl_kembali'].' '.$data['jam_kembali']),
        ];
    }

    /**
     * subtotal = biaya bersih setelah diskon otomatis.
     *
     * @return array{harga: int, durasi_hari: int, subtotal: int, diskon: int, ket_diskon: string|null}
     */
    private function biaya(array $data, int $harga, int $idCustomer): array
    {
        $durasi = Sewa::hitungDurasi(...$this->periode($data));
        $d = Diskon::hitung($harga, $durasi, ProfilCustomer::untuk([$idCustomer])[$idCustomer] ?? ProfilCustomer::baru());

        return [
            'harga' => $harga, 'durasi_hari' => $durasi,
            'subtotal' => $harga * $durasi - $d['diskon'], 'diskon' => $d['diskon'], 'ket_diskon' => $d['ket'],
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'id_mobil' => ['required', 'integer', Rule::exists('mobil', 'id_mobil')],
            'id_customer' => ['required', 'integer', Rule::exists('customer', 'id_customer')],
            'tlg_sewa' => ['required', 'date'],
            'jam_sewa' => ['required', 'date_format:H:i'],
            'tgl_kembali' => ['required', 'date', 'after_or_equal:tlg_sewa'],
            'jam_kembali' => ['required', 'date_format:H:i'],
            'bayar_awal' => ['nullable', 'integer', 'min:0'],
        ], [
            'id_mobil.required' => 'Pilih mobil terlebih dahulu.',
            'id_customer.required' => 'Pilih customer terlebih dahulu.',
            'tgl_kembali.after_or_equal' => 'Tanggal kembali tidak boleh sebelum tanggal sewa.',
        ]);

        if ($data['tlg_sewa'] === $data['tgl_kembali'] && $data['jam_kembali'] <= $data['jam_sewa']) {
            throw ValidationException::withMessages(['jam_kembali' => 'Waktu kembali harus setelah waktu sewa.']);
        }

        return $data;
    }

    /** "SW261206001 · Avanza (D 1234 AB) · Budi" untuk keterangan log. */
    public static function ringkas(Sewa $sewa): string
    {
        return $sewa->id_sewa.' · '.($sewa->mobil ? $sewa->mobil->merk.' ('.$sewa->mobil->no_plat.')' : '-').' · '.($sewa->customer->nama_customer ?? '-');
    }

    /** Nilai yang dibandingkan saat sewa diubah. */
    private static function jejak(Sewa $sewa): array
    {
        return [
            'Mobil' => $sewa->mobil ? $sewa->mobil->merk.' ('.$sewa->mobil->no_plat.')' : '-',
            'Customer' => $sewa->customer->nama_customer ?? '-',
            'Mulai' => $sewa->mulai()->format('d/m/Y H:i'),
            'Kembali' => $sewa->batasKembali()->format('d/m/Y H:i'),
            'Biaya' => Aktivitas::rp($sewa->subtotal),
            'Dibayar' => Aktivitas::rp($sewa->dp),
        ];
    }

    private function pastikanBukanBlacklist(int $idCustomer): void
    {
        $c = Customer::find($idCustomer);
        if ($c?->blacklist) {
            throw ValidationException::withMessages([
                'id_customer' => $c->nama_customer.' ada di blacklist'.($c->alasan_blacklist ? ': '.$c->alasan_blacklist : '').'.',
            ]);
        }
    }

    /**
     * Biaya sewa dibayar lunas di muka. Saat diubah, kekurangan ditagih saat itu juga
     * dan kelebihan (sewa dipersingkat) dikembalikan ke customer.
     *
     * @param  int  $sudah  yang sudah dibayar sebelumnya
     * @return array{dp: int, tambahan: int, kembalian: int, dikembalikan: int}
     */
    private function pembayaran(array $data, array $biaya, int $sudah): array
    {
        $biayaSewa = (int) round($biaya['subtotal']);
        $kurang = max(0, $biayaSewa - $sudah);
        $diterima = (int) ($data['bayar_awal'] ?? 0);

        if ($kurang > 0 && $diterima < $kurang) {
            $rp = 'Rp '.number_format($kurang, 0, ',', '.');
            throw ValidationException::withMessages([
                'bayar_awal' => $sudah > 0
                    ? "Biaya sewa naik. Terima tambahan pembayaran {$rp} terlebih dahulu."
                    : "Biaya sewa {$rp} harus dibayar lunas di awal.",
            ]);
        }

        return [
            'dp' => $biayaSewa,
            'tambahan' => $kurang,
            'kembalian' => $kurang > 0 ? $diterima - $kurang : 0,
            'dikembalikan' => max(0, $sudah - $biayaSewa),
        ];
    }
}
