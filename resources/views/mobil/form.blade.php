@extends('layouts.app')

@php
    $edit = $mobil->exists;
    $plat = array_pad(explode(' ', (string) old('no_plat', $mobil->no_plat), 3), 3, '');
    $tahunIni = (int) date('Y');
    $adaSewaAktif = $edit && $mobil->sewa()->aktif()->exists();
@endphp

@section('title', $edit ? 'Ubah mobil' : 'Tambah mobil')
@section('heading', $edit ? $mobil->merk : 'Tambah mobil')
@section('subheading', $edit ? 'Ubah data mobil #'.$mobil->id_mobil : 'Daftarkan mobil baru ke armada.')
@section('back', route('mobil.index'))

@section('content')
    <form method="POST" enctype="multipart/form-data" action="{{ $edit ? route('mobil.update', $mobil) : route('mobil.store') }}"
          x-data="{
              p1: @js($plat[0]), p2: @js($plat[1]), p3: @js($plat[2]), dupe: false,
              get plat() { return [this.p1, this.p2, this.p3].filter(Boolean).join(' ') },
              async cek() {
                  if (!this.p1 || !this.p2) return;
                  const u = new URL(@js(route('mobil.cek-plat')));
                  u.searchParams.set('no_plat', this.plat);
                  @if ($edit) u.searchParams.set('kecuali', @js($mobil->id_mobil)); @endif
                  this.dupe = (await (await fetch(u)).json()).exists;
              }
          }"
          class="grid gap-6 lg:grid-cols-3">
        @csrf
        @if ($edit) @method('PUT') @endif

        <div class="card p-6 lg:col-span-2">
            <h2 class="card-title mb-5">Informasi mobil</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label" for="merk">Merk &amp; model</label>
                    <input id="merk" name="merk" value="{{ old('merk', $mobil->merk) }}" maxlength="30" required
                           class="input @error('merk') input-invalid @enderror" placeholder="Toyota Avanza">
                    @error('merk')<p class="error">{{ $message }}</p>@enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="label" for="p1">Nomor plat</label>
                    <div class="flex items-center gap-2">
                        <input id="p1" x-model="p1" @input="p1 = p1.replace(/[^a-z]/gi, '').toUpperCase()" @blur="cek" maxlength="2" required
                               class="input w-16 text-center font-mono uppercase" placeholder="D" aria-label="Kode wilayah">
                        <input x-model="p2" @input="p2 = p2.replace(/\D/g, '')" @blur="cek" maxlength="4" inputmode="numeric" required
                               class="input w-24 text-center font-mono" placeholder="1234" aria-label="Nomor">
                        <input x-model="p3" @input="p3 = p3.replace(/[^a-z]/gi, '').toUpperCase()" @blur="cek" maxlength="3"
                               class="input w-20 text-center font-mono uppercase" placeholder="ABC" aria-label="Kode seri">
                        <span class="ml-2 hidden rounded-lg border-2 border-brand px-3 py-1 font-mono text-sm font-bold tracking-widest sm:inline"
                              x-show="plat" x-text="plat"></span>
                    </div>
                    <input type="hidden" name="no_plat" :value="plat">
                    <p class="error" x-show="dupe" x-cloak>No plat ini sudah terdaftar.</p>
                    @error('no_plat')<p class="error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="label" for="warna">Warna</label>
                    <input id="warna" name="warna" value="{{ old('warna', $mobil->warna) }}" maxlength="15" required
                           class="input @error('warna') input-invalid @enderror" placeholder="Hitam">
                    @error('warna')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="tahun">Tahun</label>
                    <select id="tahun" name="tahun" required class="input @error('tahun') input-invalid @enderror">
                        <option value="">Pilih tahun</option>
                        @for ($t = $tahunIni + 1; $t >= $tahunIni - 30; $t--)
                            <option value="{{ $t }}" @selected((int) old('tahun', $mobil->tahun) === $t)>{{ $t }}</option>
                        @endfor
                    </select>
                    @error('tahun')<p class="error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="label" for="harga">Harga sewa per hari</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-muted">Rp</span>
                        <input id="harga" name="harga" type="number" min="1" step="1000" required value="{{ old('harga', $mobil->harga) }}"
                               class="input pl-10 tabular-nums @error('harga') input-invalid @enderror" placeholder="350000">
                    </div>
                    @error('harga')<p class="error">{{ $message }}</p>@enderror
                </div>

                @if ($edit)
                    <div>
                        <label class="label" for="status">Status</label>
                        @if ($adaSewaAktif)
                            <input class="input" value="Disewa" readonly>
                            <p class="hint">Sedang disewa — berubah otomatis saat dikembalikan.</p>
                        @else
                            <select id="status" name="status" class="input">
                                @foreach (['Tersedia', 'Disewa'] as $st)
                                    <option @selected(old('status', $mobil->isTersedia() ? 'Tersedia' : 'Disewa') === $st)>{{ $st }}</option>
                                @endforeach
                            </select>
                            <p class="hint">Pilih "Disewa" untuk menahan mobil (mis. servis).</p>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        <div class="space-y-6">
            <div class="card p-6">
                <h2 class="card-title mb-4">Foto mobil</h2>
                @include('partials.image-upload', [
                    'name' => 'gambar', 'current' => $mobil->gambarUrl(), 'required' => ! $edit,
                    'hint' => 'JPG, PNG, WEBP · maks 4MB',
                ])
            </div>
            <div class="flex gap-2">
                <a href="{{ route('mobil.index') }}" class="btn btn-secondary flex-1">Batal</a>
                <button class="btn btn-primary flex-1" data-loading="Menyimpan..."><i data-lucide="check"></i> Simpan</button>
            </div>
        </div>
    </form>
@endsection
