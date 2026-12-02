@extends('layouts.app')

@section('title', 'Kondisi mobil')
@section('heading', 'Kondisi mobil · '.$sewa->id_sewa)
@section('subheading', ($sewa->mobil?->merk ?? '-').' · '.($sewa->mobil?->no_plat ?? '-').' · '.($sewa->customer->nama_customer ?? '-'))
@section('back', url()->previous() !== url()->current() ? url()->previous() : route('sewa.index'))

@section('content')
    <p class="mb-6 max-w-3xl text-sm text-muted">
        Foto bagian depan, belakang, kedua sisi, dasbor (bensin &amp; odometer), dan goresan yang sudah ada saat serah terima.
        Saat pengembalian, foto sudut yang sama agar mudah dibandingkan bila ada kerusakan baru.
    </p>

    <div class="grid gap-6 lg:grid-cols-2">
        @foreach (\App\Models\FotoKondisi::TAHAP as $tahap => $judul)
            @php
                $daftar = $foto->get($tahap, collect());
                $catatan = $tahap === 'serah' ? $sewa->catatan_serah : $sewa->catatan_kembali;
            @endphp
            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">{{ $judul }}</h2>
                        <p class="text-xs text-muted">{{ $daftar->count() }} foto</p>
                    </div>
                    @if ($tahap === 'kembali' && $sewa->biaya_kerusakan > 0)
                        <span class="badge badge-danger">Kerusakan Rp {{ number_format($sewa->biaya_kerusakan, 0, ',', '.') }}</span>
                    @endif
                </div>

                <div class="p-5">
                    @if ($daftar->isNotEmpty())
                        <div class="grid grid-cols-3 gap-2">
                            @foreach ($daftar as $f)
                                <div class="group relative aspect-[4/3] overflow-hidden rounded-lg bg-neutral-100">
                                    <img src="{{ $f->url() }}" alt="" data-preview data-title="{{ $judul }} · {{ $f->created_at?->translatedFormat('d M Y H:i') }}"
                                         class="size-full cursor-zoom-in object-cover">
                                    @unless ($sewa->isBatal())
                                        <form method="POST" action="{{ route('kondisi.destroy', $f) }}" data-danger data-confirm-title="Hapus foto ini?" data-confirm="Foto dihapus permanen."
                                              class="absolute right-1 top-1 opacity-0 transition group-hover:opacity-100 focus-within:opacity-100">
                                            @csrf @method('DELETE')
                                            <button class="grid size-7 place-items-center rounded-md bg-paper/90 text-danger shadow" aria-label="Hapus foto"><i data-lucide="trash-2" class="size-3.5"></i></button>
                                        </form>
                                    @endunless
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="grid place-items-center rounded-xl border border-dashed border-line py-8 text-sm text-muted">
                            <i data-lucide="camera" class="mb-2 size-6 text-neutral-300"></i>
                            Belum ada foto.
                        </div>
                    @endif

                    @unless ($sewa->isBatal())
                        <form method="POST" action="{{ route('kondisi.store', $sewa) }}" enctype="multipart/form-data" class="mt-5 space-y-3 border-t border-line pt-5">
                            @csrf
                            <input type="hidden" name="tahap" value="{{ $tahap }}">
                            <div>
                                <label class="label">Tambah foto</label>
                                {{-- capture: di HP langsung membuka kamera belakang --}}
                                <input type="file" name="foto[]" accept="image/*" capture="environment" multiple class="input h-auto py-2 text-sm">
                            </div>
                            <div>
                                <label class="label">Catatan kondisi</label>
                                <input type="text" name="catatan" value="{{ $catatan }}" maxlength="255" class="input" placeholder="Mis. baret pintu kiri, bensin 1/2, km 45.210">
                            </div>
                            @error('foto')<p class="error">{{ $message }}</p>@enderror
                            @error('foto.*')<p class="error">{{ $message }}</p>@enderror
                            <button class="btn btn-secondary btn-sm" data-loading="Mengunggah..."><i data-lucide="upload"></i> Simpan</button>
                        </form>
                    @elseif ($catatan)
                        <p class="mt-4 text-sm"><span class="text-muted">Catatan:</span> {{ $catatan }}</p>
                    @endunless
                </div>
            </section>
        @endforeach
    </div>
@endsection
