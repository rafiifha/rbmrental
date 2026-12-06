<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Support\Aktivitas;
use App\Support\ProfilCustomer;
use App\Support\Upload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $hanyaBlacklist = $request->boolean('blacklist');

        $customers = Customer::query()
            ->withCount(['sewa as sewa_aktif_count' => fn ($q) => $q->aktif()])
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('nama_customer', 'like', "%{$search}%")
                ->orWhere('id_customer', 'like', "%{$search}%")
                ->orWhere('no_telpon', 'like', "%{$search}%")
                ->orWhere('no_identitas', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('alamat', 'like', "%{$search}%")))
            ->when($hanyaBlacklist, fn ($q) => $q->where('blacklist', true))
            ->orderBy('id_customer')
            ->paginate(15)
            ->withQueryString();

        $jumlahBlacklist = Customer::where('blacklist', true)->count();

        return view('customer.index', compact('customers', 'search', 'hanyaBlacklist', 'jumlahBlacklist'));
    }

    public function create(): View
    {
        return view('customer.form', ['customer' => new Customer(['id_customer' => Customer::nextId()])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $id = Customer::nextId();

        $data['foto_identitas'] = Upload::simpan($request->file('foto_identitas'), Customer::UPLOAD_DIR, 'id'.$id.'_'.time());

        $c = Customer::create([...$data, 'id_customer' => $id]);
        Aktivitas::catat('customer_buat', $c, $c->nama_customer.' · '.$c->no_telpon);

        return redirect()->route('customer.index')->with('success', 'Data customer berhasil ditambahkan.');
    }

    public function edit(Customer $customer): View
    {
        return view('customer.form', [
            'customer' => $customer,
            'profil' => ProfilCustomer::untuk([$customer->id_customer])[$customer->id_customer] ?? ProfilCustomer::baru(),
        ]);
    }

    public function blacklist(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validateWithBag('blacklist', [
            'alasan_blacklist' => ['required', 'string', 'max:255'],
        ], ['alasan_blacklist.required' => 'Tuliskan alasan blacklist.']);

        $customer->forceFill([...$data, 'blacklist' => true, 'tgl_blacklist' => now()])->save();
        Aktivitas::catat('blacklist', $customer, $customer->nama_customer.': '.$data['alasan_blacklist']);

        $terbuka = $customer->sewa()->dipesan()->count();

        return back()->with('toast', [
            'type' => 'success', 'title' => $customer->nama_customer.' masuk blacklist',
            'message' => 'Tidak bisa dipilih untuk sewa baru.'.($terbuka ? " Masih ada {$terbuka} booking: batalkan di menu Sewa bila perlu." : ''),
            ...($terbuka ? ['duration' => 10000] : []),
        ]);
    }

    public function hapusBlacklist(Customer $customer): RedirectResponse
    {
        $alasan = $customer->alasan_blacklist;
        $customer->forceFill(['blacklist' => false, 'alasan_blacklist' => null, 'tgl_blacklist' => null])->save();
        Aktivitas::catat('blacklist_cabut', $customer, $customer->nama_customer, $alasan ? ['Alasan sebelumnya' => $alasan] : []);

        return back()->with('toast', ['type' => 'success', 'title' => $customer->nama_customer.' dikeluarkan dari blacklist']);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $data = $this->validated($request, $customer);

        if ($request->hasFile('foto_identitas')) {
            $lama = $customer->foto_identitas;
            $data['foto_identitas'] = Upload::simpan(
                $request->file('foto_identitas'), Customer::UPLOAD_DIR, 'id'.$customer->id_customer.'_'.time()
            );
            Upload::hapus(Customer::UPLOAD_DIR, $lama);
        }

        $label = ['nama_customer' => 'Nama', 'gender' => 'Gender', 'no_telpon' => 'Telepon', 'no_identitas' => 'KTP/SIM', 'email' => 'Email', 'alamat' => 'Alamat'];
        $beda = Aktivitas::beda($customer->only(array_keys($label)), [...$customer->only(array_keys($label)), ...$data], $label);
        if ($request->hasFile('foto_identitas')) {
            $beda['Foto identitas'] = ['lama', 'baru'];
        }

        $customer->update($data);

        if ($beda) {
            Aktivitas::catat('customer_ubah', $customer, $customer->nama_customer.' diubah: '.implode(', ', array_keys($beda)), $beda);
        }

        return redirect()->route('customer.index')->with('success', 'Data customer berhasil diperbarui.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->punyaSewaTerbuka()) {
            return back()->with('error', 'Customer masih punya sewa berjalan atau booking, tidak bisa dihapus.');
        }

        if ($customer->sewa()->exists()) {
            return back()->with('error', 'Customer sudah punya riwayat sewa. Hapus data sewanya di Laporan terlebih dahulu.');
        }

        Upload::hapus(Customer::UPLOAD_DIR, $customer->foto_identitas);
        $customer->delete();
        Aktivitas::catat('customer_hapus', $customer, $customer->nama_customer.' · '.$customer->no_telpon);

        return redirect()->route('customer.index')->with('success', 'Data customer berhasil dihapus.');
    }

    public function cekTelpon(Request $request): JsonResponse
    {
        $exists = Customer::where('no_telpon', (string) $request->query('no_telpon'))
            ->when($request->query('kecuali'), fn ($q, $id) => $q->where('id_customer', '!=', $id))
            ->exists();

        return response()->json(['exists' => $exists]);
    }

    private function validated(Request $request, ?Customer $customer = null): array
    {
        return $request->validate([
            'nama_customer' => ['required', 'string', 'max:100'],
            'gender' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
            'no_telpon' => [
                'required', 'regex:/^[0-9]{8,15}$/',
                Rule::unique('customer', 'no_telpon')->ignore($customer?->id_customer, 'id_customer'),
            ],
            'no_identitas' => [
                'nullable', 'regex:/^[0-9]{10,20}$/',
                Rule::unique('customer', 'no_identitas')->ignore($customer?->id_customer, 'id_customer'),
            ],
            'email' => ['nullable', 'email', 'max:100'],
            'alamat' => ['required', 'string', 'max:255'],
            'foto_identitas' => [$customer ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'no_telpon.regex' => 'Nomor telepon harus berupa angka (8–15 digit).',
            'no_telpon.unique' => 'Nomor telepon sudah terdaftar.',
            'no_identitas.regex' => 'No. KTP/SIM harus berupa angka (10–20 digit).',
            'no_identitas.unique' => 'No. KTP/SIM sudah terdaftar untuk customer lain.',
            'foto_identitas.max' => 'Ukuran foto identitas maksimal 2MB.',
        ]);
    }
}
