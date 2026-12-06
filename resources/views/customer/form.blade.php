@extends('layouts.app')

@php($edit = $customer->exists)

@section('title', $edit ? 'Ubah customer' : 'Tambah customer')
@section('heading', $edit ? $customer->nama_customer : 'Tambah customer')
@section('subheading', $edit ? 'Ubah data customer #'.$customer->id_customer : 'Daftarkan penyewa baru.')
@section('back', route('customer.index'))

@section('content')
    <form method="POST" enctype="multipart/form-data" action="{{ $edit ? route('customer.update', $customer) : route('customer.store') }}"
          class="grid gap-6 lg:grid-cols-3"
          x-data="{
              telp: @js(old('no_telpon', $customer->no_telpon)), dupe: false, alamat: @js(old('alamat', $customer->alamat) ?? ''),
              async cek() {
                  if (this.telp.length < 8) return;
                  const u = new URL(@js(route('customer.cek-telpon')));
                  u.searchParams.set('no_telpon', this.telp);
                  @if ($edit) u.searchParams.set('kecuali', @js($customer->id_customer)); @endif
                  this.dupe = (await (await fetch(u)).json()).exists;
              }
          }">
        @csrf
        @if ($edit) @method('PUT') @endif

        <div class="card p-6 lg:col-span-2">
            <h2 class="card-title mb-5">Data diri</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label" for="nama_customer">Nama lengkap</label>
                    <input id="nama_customer" name="nama_customer" value="{{ old('nama_customer', $customer->nama_customer) }}" maxlength="100" required
                           class="input @error('nama_customer') input-invalid @enderror" placeholder="Nama sesuai KTP">
                    @error('nama_customer')<p class="error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <span class="label">Gender</span>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach (['Laki-laki', 'Perempuan'] as $g)
                            <label class="flex h-10 cursor-pointer items-center justify-center rounded-xl border border-line text-sm font-medium transition
                                          has-[:checked]:border-brand has-[:checked]:bg-brand has-[:checked]:text-white hover:border-neutral-400">
                                <input type="radio" name="gender" value="{{ $g }}" class="sr-only" required @checked(old('gender', $customer->gender) === $g)>
                                {{ $g }}
                            </label>
                        @endforeach
                    </div>
                    @error('gender')<p class="error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="label" for="no_telpon">No. telepon</label>
                    <div class="input-group">
                        <i data-lucide="phone"></i>
                        <input id="no_telpon" name="no_telpon" x-model="telp" @input="telp = telp.replace(/\D/g, '')" @blur="cek"
                               inputmode="numeric" maxlength="15" required class="input tabular-nums @error('no_telpon') input-invalid @enderror"
                               :class="dupe && 'input-invalid'" placeholder="08xxxxxxxxxx">
                    </div>
                    <p class="error" x-show="dupe" x-cloak>Nomor ini sudah terdaftar.</p>
                    @error('no_telpon')<p class="error">{{ $message }}</p>@enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="label" for="email">Email <span class="font-normal text-muted">(opsional)</span></label>
                    <div class="input-group">
                        <i data-lucide="mail"></i>
                        <input id="email" name="email" type="email" maxlength="100" value="{{ old('email', $customer->email) }}"
                               class="input @error('email') input-invalid @enderror" placeholder="nama@email.com" autocomplete="off">
                    </div>
                    <p class="hint">Untuk konfirmasi booking, pengingat pengambilan/pengembalian, dan nota.</p>
                    @error('email')<p class="error">{{ $message }}</p>@enderror
                </div>

                <div class="sm:col-span-2">
                    <div class="flex items-center justify-between">
                        <label class="label" for="alamat">Alamat</label>
                        <span class="text-xs tabular-nums" :class="alamat.length > 230 ? 'text-ink font-medium' : 'text-muted'" x-text="alamat.length + '/255'"></span>
                    </div>
                    <textarea id="alamat" name="alamat" rows="3" maxlength="255" required x-model="alamat"
                              class="input @error('alamat') input-invalid @enderror" placeholder="Jl. Contoh No. 1, Bandung"></textarea>
                    @error('alamat')<p class="error">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="card p-6">
                <h2 class="card-title mb-1">Foto identitas</h2>
                <p class="mb-4 text-xs text-muted">KTP atau SIM yang masih berlaku.</p>
                @include('partials.image-upload', [
                    'name' => 'foto_identitas', 'current' => $customer->fotoUrl(), 'required' => ! $edit,
                    'hint' => 'JPG, PNG, WEBP · maks 2MB',
                ])
            </div>
            <div class="flex gap-2">
                <a href="{{ route('customer.index') }}" class="btn btn-secondary flex-1">Batal</a>
                <button class="btn btn-primary flex-1" data-loading="Menyimpan..."><i data-lucide="check"></i> Simpan</button>
            </div>
        </div>
    </form>
@endsection
