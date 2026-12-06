<?php

namespace App\Http\Controllers;

use App\Models\Customer;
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

        $customers = Customer::query()
            ->withCount(['sewa as sewa_aktif_count' => fn ($q) => $q->aktif()])
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('nama_customer', 'like', "%{$search}%")
                ->orWhere('id_customer', 'like', "%{$search}%")
                ->orWhere('no_telpon', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('alamat', 'like', "%{$search}%")))
            ->orderBy('id_customer')
            ->paginate(15)
            ->withQueryString();

        return view('customer.index', compact('customers', 'search'));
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

        Customer::create([...$data, 'id_customer' => $id]);

        return redirect()->route('customer.index')->with('success', 'Data customer berhasil ditambahkan.');
    }

    public function edit(Customer $customer): View
    {
        return view('customer.form', compact('customer'));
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

        $customer->update($data);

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
            'email' => ['nullable', 'email', 'max:100'],
            'alamat' => ['required', 'string', 'max:255'],
            'foto_identitas' => [$customer ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'no_telpon.regex' => 'Nomor telepon harus berupa angka (8–15 digit).',
            'no_telpon.unique' => 'Nomor telepon sudah terdaftar.',
            'foto_identitas.max' => 'Ukuran foto identitas maksimal 2MB.',
        ]);
    }
}
