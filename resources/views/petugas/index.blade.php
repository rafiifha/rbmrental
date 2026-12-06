@extends('layouts.app')

@section('title', 'Petugas')
@section('heading', 'Petugas')
@section('subheading', 'Akun yang dapat masuk ke aplikasi. Admin bisa mengelola petugas, pengaturan email, dan menghapus mobil/customer.')

@section('content')
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="table-wrap">
                <table class="table table-cards">
                    <thead><tr><th>Nama</th><th>Username</th><th>Peran</th><th>Keamanan</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($petugas as $p)
                        @php($hashed = password_get_info((string) $p->password)['algo'] !== null)
                        <tr>
                            <td class="max-md:order-1">
                                <div class="flex items-center gap-3">
                                    <span class="grid size-9 place-items-center rounded-full bg-neutral-100 text-xs font-semibold">
                                        {{ mb_strtoupper(mb_substr($p->nama_petugas, 0, 1)) }}
                                    </span>
                                    <div>
                                        <p class="font-medium">{{ $p->nama_petugas }}</p>
                                        @if ($p->is(auth()->user()))<p class="text-xs text-muted">Anda</p>@endif
                                    </div>
                                </div>
                            </td>
                            <td class="font-mono text-xs max-md:order-3" data-label="Username">{{ '@'.$p->username }}</td>
                            <td class="max-md:order-2 max-md:justify-self-end">
                                @if ($p->is(auth()->user()) || ($p->isAdmin() && $jumlahAdmin <= 1))
                                    <span class="badge {{ $p->isAdmin() ? 'badge-dark' : 'badge-light' }}"
                                          @if ($p->isAdmin() && $jumlahAdmin <= 1) title="Admin terakhir tidak bisa diturunkan" @endif>{{ $p->isAdmin() ? 'Admin' : 'Petugas' }}</span>
                                @else
                                    <form method="POST" action="{{ route('petugas.peran', $p) }}">
                                        @csrf @method('PUT')
                                        <select name="peran" class="input h-8 w-auto py-0 text-xs" aria-label="Peran {{ $p->nama_petugas }}" onchange="this.form.requestSubmit()">
                                            <option value="admin" @selected($p->isAdmin())>Admin</option>
                                            <option value="petugas" @selected(! $p->isAdmin())>Petugas</option>
                                        </select>
                                    </form>
                                @endif
                            </td>
                            <td class="max-md:order-4 max-md:text-right" data-label="Keamanan">
                                @if ($hashed)
                                    <span class="badge badge-light">Password terenkripsi</span>
                                @else
                                    <span class="badge badge-danger" title="Akan terenkripsi otomatis saat petugas ini login">Belum login sejak migrasi</span>
                                @endif
                            </td>
                            <td class="text-right max-md:order-5 max-md:col-span-2 max-md:empty:hidden">
                                @unless ($p->is(auth()->user()) || ($p->isAdmin() && $jumlahAdmin <= 1))
                                    <form method="POST" action="{{ route('petugas.destroy', $p) }}" data-danger
                                          data-confirm-title="Hapus {{ $p->nama_petugas }}?" data-confirm="Petugas ini tidak akan bisa masuk lagi.">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-ghost btn-icon btn-sm hover:!text-danger" aria-label="Hapus"><i data-lucide="trash-2"></i></button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <form method="POST" action="{{ route('petugas.store') }}" class="card p-6 lg:self-start">
            @csrf
            <h2 class="card-title">Tambah petugas</h2>
            <p class="mb-5 mt-1 text-xs text-muted">Pendaftaran mandiri dinonaktifkan; akun baru dibuat dari sini.</p>
            <div class="space-y-4">
                @foreach ([
                    ['nama_petugas', 'Nama', 'text', 'Nama lengkap'],
                    ['username', 'Username', 'text', 'huruf, angka, - atau _'],
                    ['password', 'Password', 'password', 'Minimal 8 karakter'],
                    ['password_confirmation', 'Ulangi password', 'password', ''],
                ] as [$name, $label, $type, $ph])
                    <div>
                        <label class="label" for="{{ $name }}">{{ $label }}</label>
                        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" required placeholder="{{ $ph }}"
                               @if ($type === 'text') value="{{ old($name) }}" @else autocomplete="new-password" @endif
                               class="input {{ $errors->tambah->has($name) ? 'input-invalid' : '' }}">
                        @if ($errors->tambah->has($name))<p class="error">{{ $errors->tambah->first($name) }}</p>@endif
                    </div>
                @endforeach
                <div>
                    <label class="label" for="peran">Peran</label>
                    <select id="peran" name="peran" class="input {{ $errors->tambah->has('peran') ? 'input-invalid' : '' }}">
                        <option value="petugas" @selected(old('peran', 'petugas') === 'petugas')>Petugas: operasional harian</option>
                        <option value="admin" @selected(old('peran') === 'admin')>Admin: akses penuh</option>
                    </select>
                    @if ($errors->tambah->has('peran'))<p class="error">{{ $errors->tambah->first('peran') }}</p>@endif
                </div>
            </div>
            <button class="btn btn-primary mt-6 w-full" data-loading="Menyimpan..."><i data-lucide="plus"></i> Tambah petugas</button>
        </form>
    </div>

    {{-- Pengaturan email --}}
    <div class="mt-10 mb-4">
        <h2 class="text-lg font-semibold tracking-tight">Email pengingat</h2>
        <p class="text-sm text-muted">Konfirmasi booking, pengingat ambil &amp; kembali, pemberitahuan terlambat, dan nota dikirim otomatis ke email customer.</p>
    </div>
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card p-6 lg:self-start">
            <div class="flex items-center justify-between">
                <h3 class="card-title">Status pengiriman</h3>
                @if ($email['aktif'])
                    <span class="badge badge-dark">Aktif</span>
                @else
                    <span class="badge badge-danger">Belum diatur</span>
                @endif
            </div>
            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-muted">Mode</dt><dd class="font-mono text-xs">{{ $email['mailer'] }}</dd></div>
                @if ($email['host'])
                    <div class="flex justify-between gap-4"><dt class="text-muted">Server</dt><dd class="truncate font-mono text-xs">{{ $email['host'] }}</dd></div>
                @endif
                <div class="flex justify-between gap-4"><dt class="text-muted">Pengirim</dt><dd class="truncate text-xs">{{ $email['nama'] }} &lt;{{ $email['dari'] }}&gt;</dd></div>
            </dl>
            @unless ($email['aktif'])
                <p class="mt-4 rounded-xl bg-neutral-100 p-3 text-xs leading-5 text-neutral-700">
                    Email saat ini hanya ditulis ke <span class="font-mono">storage/logs/laravel.log</span>, belum benar-benar dikirim.
                    Isi pengaturan SMTP di file <span class="font-mono">.env</span> (lihat README).
                </p>
            @endunless

            <form method="POST" action="{{ route('petugas.tes-email') }}" class="mt-5 border-t border-line pt-5">
                @csrf
                <label class="label" for="tujuan">Kirim email uji ke</label>
                <div class="flex gap-2">
                    <input id="tujuan" name="tujuan" type="email" required placeholder="nama@email.com" value="{{ old('tujuan') }}"
                           class="input {{ $errors->email->has('tujuan') ? 'input-invalid' : '' }}">
                    <button class="btn btn-secondary" data-loading="..."><i data-lucide="arrow-right"></i></button>
                </div>
                @if ($errors->email->has('tujuan'))<p class="error">{{ $errors->email->first('tujuan') }}</p>@endif
            </form>
        </div>

        <div class="card lg:col-span-2">
            <div class="card-header"><h3 class="card-title">Email terakhir</h3></div>
            @forelse ($riwayatEmail as $e)
                <div class="flex items-center gap-3 border-b border-line/70 px-5 py-3 text-sm last:border-0">
                    <span class="grid size-8 shrink-0 place-items-center rounded-full {{ $e->status === 'terkirim' ? 'bg-neutral-100' : 'bg-red-50 text-danger' }}">
                        <i data-lucide="{{ $e->status === 'terkirim' ? 'check' : 'x' }}" class="size-4"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate"><span class="font-medium">{{ $e->label() }}</span> · {{ $e->sewa->customer->nama_customer ?? '-' }}
                            <span class="font-mono text-xs text-muted">{{ $e->id_sewa }}</span></p>
                        <p class="truncate text-xs {{ $e->status === 'gagal' ? 'text-danger' : 'text-muted' }}">
                            {{ $e->status === 'gagal' ? 'Gagal: '.$e->error : $e->email }}
                        </p>
                    </div>
                    <span class="shrink-0 text-xs text-muted">{{ $e->created_at?->diffForHumans() }}</span>
                </div>
            @empty
                <div class="empty"><i data-lucide="inbox"></i>Belum ada email yang dikirim.</div>
            @endforelse
        </div>
    </div>
@endsection
