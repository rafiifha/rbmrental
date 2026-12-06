@extends('layouts.app')

@php($edit = $customer->exists)

@section('title', $edit ? 'Ubah customer' : 'Tambah customer')
@section('heading', $edit ? $customer->nama_customer : 'Tambah customer')
@section('subheading', $edit ? 'Ubah data customer #'.$customer->id_customer : 'Daftarkan penyewa baru.')
@section('back', route('customer.index'))

@section('content')
    @if ($edit && $customer->blacklist)
        <div class="mb-6 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-danger">
            <i data-lucide="ban" class="mt-0.5 size-5 shrink-0"></i>
            <div>
                <p class="font-semibold">Customer ini ada di blacklist</p>
                <p class="mt-0.5 text-red-800">{{ $customer->alasan_blacklist }}
                    @if ($customer->tgl_blacklist)<span class="text-red-700/70"> · sejak {{ $customer->tgl_blacklist->translatedFormat('d M Y') }}</span>@endif
                </p>
                <p class="mt-1 text-xs text-red-700/80">Tidak bisa dipilih untuk sewa atau booking baru.</p>
            </div>
        </div>
    @endif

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
                <h2 class="card-title mb-1">Identitas</h2>
                <p class="mb-4 text-xs text-muted">KTP atau SIM yang masih berlaku.</p>
                <div class="mb-4">
                    <label class="label" for="no_identitas">No. KTP / SIM <span class="font-normal text-muted">· opsional</span></label>
                    <input id="no_identitas" name="no_identitas" value="{{ old('no_identitas', $customer->no_identitas) }}" inputmode="numeric" maxlength="20"
                           x-data @input="$el.value = $el.value.replace(/\D/g, '')"
                           class="input tabular-nums @error('no_identitas') input-invalid @enderror" placeholder="16 digit NIK atau nomor SIM">
                    @error('no_identitas')<p class="error">{{ $message }}</p>@enderror
                </div>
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

    @if ($edit)
        {{-- Riwayat & blacklist --}}
        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <div class="card p-6 lg:col-span-2">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="card-title">Riwayat sewa</h2>
                    <span class="badge {{ ['bahaya' => 'badge-danger', 'baik' => 'badge-ok'][$profil['nada']] ?? 'badge-light' }}">{{ $profil['label'] }}</span>
                </div>
                <dl class="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                    @foreach ([['Selesai', $profil['selesai']], ['Telat', $profil['telat']], ['Batal', $profil['batal']], ['Total denda', 'Rp '.number_format($profil['denda'], 0, ',', '.')]] as [$l, $v])
                        <div class="rounded-xl bg-neutral-50 px-3 py-2.5">
                            <dt class="text-xs text-muted">{{ $l }}</dt>
                            <dd class="mt-0.5 font-semibold tabular-nums">{{ $v }}</dd>
                        </div>
                    @endforeach
                </dl>
                @if ($profil['catatan'])
                    <p class="mt-3 text-xs {{ $profil['nada'] === 'bahaya' ? 'text-danger' : 'text-muted' }}">{{ $profil['catatan'] }}</p>
                @endif
            </div>

            @if (auth()->user()->isAdmin())
                <div class="card p-6 lg:self-start">
                    <h2 class="card-title">Blacklist</h2>
                    @if ($customer->blacklist)
                        <p class="mt-1 text-xs text-muted">Cabut bila masalahnya sudah selesai, agar customer bisa menyewa lagi.</p>
                        <form method="POST" action="{{ route('customer.blacklist.hapus', $customer) }}" class="mt-4"
                              data-confirm-title="Cabut blacklist?" data-confirm="{{ $customer->nama_customer }} akan bisa menyewa lagi." data-confirm-text="Cabut">
                            @csrf @method('DELETE')
                            <button class="btn btn-secondary w-full" data-loading="Menyimpan..."><i data-lucide="rotate-ccw"></i> Cabut blacklist</button>
                        </form>
                    @else
                        <p class="mt-1 text-xs text-muted">Customer yang di-blacklist tidak bisa dipilih untuk sewa atau booking baru.</p>
                        <form method="POST" action="{{ route('customer.blacklist', $customer) }}" class="mt-4 space-y-3" data-danger
                              data-confirm-title="Blacklist {{ $customer->nama_customer }}?" data-confirm="Customer ini tidak akan bisa menyewa lagi sampai blacklist dicabut." data-confirm-text="Blacklist">
                            @csrf
                            <div>
                                <label class="label" for="alasan_blacklist">Alasan</label>
                                <textarea id="alasan_blacklist" name="alasan_blacklist" rows="2" maxlength="255" required
                                          class="input {{ $errors->blacklist->has('alasan_blacklist') ? 'input-invalid' : '' }}"
                                          placeholder="Mis. mobil dikembalikan rusak, tidak membayar denda">{{ old('alasan_blacklist') }}</textarea>
                                @if ($errors->blacklist->has('alasan_blacklist'))<p class="error">{{ $errors->blacklist->first('alasan_blacklist') }}</p>@endif
                            </div>
                            <button class="btn btn-danger w-full" data-loading="Menyimpan..."><i data-lucide="ban"></i> Masukkan blacklist</button>
                        </form>
                    @endif
                </div>
            @endif
        </div>
    @endif
@endsection
