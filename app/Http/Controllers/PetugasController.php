<?php

namespace App\Http\Controllers;

use App\Models\PengingatEmail;
use App\Models\Petugas;
use App\Support\Aktivitas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

/** Pengganti halaman register publik: petugas baru hanya bisa ditambahkan oleh admin. */
class PetugasController extends Controller
{
    public function index(): View
    {
        $mailer = config('mail.default');

        return view('petugas.index', [
            'petugas' => Petugas::orderByRaw('peran = ? desc', [Petugas::ADMIN])->orderBy('nama_petugas')->get(),
            'jumlahAdmin' => Petugas::where('peran', Petugas::ADMIN)->count(),
            'email' => [
                'mailer' => $mailer,
                'aktif' => ! in_array($mailer, ['log', 'array'], true),
                'host' => config("mail.mailers.{$mailer}.host"),
                'dari' => config('mail.from.address'),
                'nama' => config('mail.from.name'),
            ],
            'riwayatEmail' => PengingatEmail::with('sewa.customer')->latest('id')->limit(8)->get(),
        ]);
    }

    public function tesEmail(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('email', ['tujuan' => ['required', 'email']]);

        try {
            Mail::raw(
                "Halo,\n\nIni email uji dari aplikasi ".config('app.name').".\nJika Anda menerima email ini, pengaturan email sudah benar dan pengingat ke customer akan terkirim.\n\nDikirim ".now()->translatedFormat('l, d F Y H:i').'.',
                fn ($m) => $m->to($data['tujuan'])->subject('Email uji · '.config('app.name'))
            );
        } catch (Throwable $e) {
            return back()->with('toast', ['type' => 'error', 'title' => 'Email uji gagal', 'message' => mb_substr($e->getMessage(), 0, 200), 'duration' => 12000]);
        }

        return back()->with('toast', in_array(config('mail.default'), ['log', 'array'], true)
            ? ['type' => 'warning', 'title' => 'Email hanya ditulis ke log', 'message' => 'Mode email masih "log" — isi pengaturan SMTP di file .env agar benar-benar terkirim.', 'duration' => 10000]
            : ['type' => 'success', 'title' => 'Email uji terkirim', 'message' => 'Cek kotak masuk '.$data['tujuan'].' (juga folder spam).']);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('tambah', [
            'nama_petugas' => ['required', 'string', 'max:50'],
            'username' => ['required', 'string', 'max:30', 'alpha_dash', Rule::unique('petugas', 'username')],
            'peran' => ['required', Rule::in([Petugas::ADMIN, Petugas::PETUGAS])],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'username.unique' => 'Username sudah digunakan.',
        ]);

        $baru = Petugas::create([
            ...$data,
            'id_petugas' => (int) Petugas::max('id_petugas') + 1,
            'password' => Hash::make($data['password']),
        ]);
        Aktivitas::catat('petugas_buat', $baru, $baru->nama_petugas.' (@'.$baru->username.') sebagai '.$baru->peran);

        return back()->with('toast', ['type' => 'success', 'title' => 'Petugas '.$data['nama_petugas'].' ditambahkan']);
    }

    public function destroy(Request $request, Petugas $petugas): RedirectResponse
    {
        if ($petugas->is($request->user())) {
            return back()->with('toast', ['type' => 'error', 'title' => 'Tidak bisa menghapus akun yang sedang dipakai.']);
        }

        if ($this->adminTerakhir($petugas)) {
            return back()->with('toast', ['type' => 'error', 'title' => 'Minimal harus ada satu admin.']);
        }

        $petugas->delete();
        Aktivitas::catat('petugas_hapus', $petugas, $petugas->nama_petugas.' (@'.$petugas->username.')');

        return back()->with('toast', ['type' => 'success', 'title' => 'Petugas '.$petugas->nama_petugas.' dihapus']);
    }

    public function updatePeran(Request $request, Petugas $petugas): RedirectResponse
    {
        $data = $request->validate(['peran' => ['required', Rule::in([Petugas::ADMIN, Petugas::PETUGAS])]]);

        if ($petugas->is($request->user())) {
            return back()->with('toast', ['type' => 'error', 'title' => 'Tidak bisa mengubah peran akun sendiri.']);
        }

        if ($data['peran'] !== Petugas::ADMIN && $this->adminTerakhir($petugas)) {
            return back()->with('toast', ['type' => 'error', 'title' => 'Minimal harus ada satu admin.']);
        }

        $lama = $petugas->peran;
        $petugas->update(['peran' => $data['peran']]);
        if ($lama !== $petugas->peran) {
            Aktivitas::catat('petugas_peran', $petugas, $petugas->nama_petugas.': '.$lama.' → '.$petugas->peran);
        }

        return back()->with('toast', ['type' => 'success', 'title' => $petugas->nama_petugas.' sekarang '.($petugas->isAdmin() ? 'admin' : 'petugas')]);
    }

    private function adminTerakhir(Petugas $petugas): bool
    {
        return $petugas->isAdmin() && Petugas::where('peran', Petugas::ADMIN)->count() <= 1;
    }

    public function editPassword(): View
    {
        return view('petugas.password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'password_lama' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8), 'different:password_lama'],
        ], [
            'password_lama.current_password' => 'Password lama salah.',
            'password.different' => 'Password baru harus berbeda dari password lama.',
        ]);

        $request->user()->update(['password' => Hash::make($data['password'])]);

        return redirect()->route('dashboard')->with('toast', ['type' => 'success', 'title' => 'Password berhasil diganti']);
    }
}
