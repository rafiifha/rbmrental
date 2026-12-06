@extends('layouts.app')

@section('title', 'Customer')
@section('heading', 'Customer')
@section('subheading', 'Data penyewa beserta foto identitasnya.')

@section('actions')
    <a href="{{ route('customer.create') }}" class="btn btn-primary"><i data-lucide="plus"></i> Tambah customer</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header flex-wrap gap-3">
            <form method="GET" action="{{ route('customer.index') }}" data-live class="input-group w-full sm:w-80">
                <i data-lucide="search"></i>
                @if ($hanyaBlacklist)<input type="hidden" name="blacklist" value="1">@endif
                <input type="search" name="search" value="{{ $search }}" class="input" placeholder="Cari nama, telepon, KTP/SIM, alamat…">
            </form>
            <div class="flex items-center gap-3">
                <span id="live-jumlah" data-live-region class="hidden text-xs text-muted sm:block">{{ $customers->total() }} customer</span>
                @if ($jumlahBlacklist || $hanyaBlacklist)
                    <a href="{{ route('customer.index', array_filter(['search' => $search, 'blacklist' => $hanyaBlacklist ? null : 1])) }}"
                       class="btn btn-sm {{ $hanyaBlacklist ? 'btn-danger' : 'btn-secondary' }}">
                        <i data-lucide="ban"></i> Blacklist <span class="tabular-nums">{{ $jumlahBlacklist }}</span>
                        @if ($hanyaBlacklist)<i data-lucide="x"></i>@endif
                    </a>
                @endif
            </div>
        </div>
        <div id="live-hasil" data-live-region>
        <div class="table-wrap">
            <table class="table table-cards">
                <thead>
                <tr><th>Customer</th><th>Kontak</th><th>Alamat</th><th>Identitas</th><th>Status</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody>
                @forelse ($customers as $c)
                    <tr>
                        <td class="max-md:order-1">
                            <div class="flex items-center gap-3">
                                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-brand-soft text-xs font-semibold text-brand-dark">
                                    {{ \Illuminate\Support\Str::of($c->nama_customer)->explode(' ')->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('') }}
                                </span>
                                <div>
                                    <p class="font-medium">{{ $c->nama_customer }}</p>
                                    <p class="text-xs text-muted">#{{ $c->id_customer }} · {{ $c->gender }}@if ($c->no_identitas) · <span class="tabular-nums">{{ $c->no_identitas }}</span>@endif</p>
                                </div>
                            </div>
                        </td>
                        <td class="whitespace-nowrap max-md:order-3" data-label="Kontak">
                            <p class="tabular-nums">{{ $c->no_telpon }}</p>
                            @if ($c->email)
                                <p class="max-w-48 truncate text-xs text-muted">{{ $c->email }}</p>
                            @else
                                <p class="text-xs text-neutral-400">Tanpa email</p>
                            @endif
                        </td>
                        <td class="max-w-56 truncate text-muted max-md:order-5 max-md:col-span-2 max-md:max-w-none max-md:whitespace-normal max-md:line-clamp-2" data-label="Alamat">{{ $c->alamat }}</td>
                        <td class="max-md:order-4 max-md:text-right" data-label="Identitas">
                            @if ($c->fotoUrl())
                                <img src="{{ $c->fotoUrl() }}" alt="Identitas {{ $c->nama_customer }}" class="thumb" data-preview data-title="Identitas · {{ $c->nama_customer }}">
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="max-md:order-2 max-md:text-right">
                            @if ($c->blacklist)
                                <span class="badge badge-danger" title="{{ $c->alasan_blacklist }}">Blacklist</span>
                            @elseif ($c->sewa_aktif_count)
                                <span class="badge badge-info">Menyewa</span>
                            @else
                                <span class="badge badge-ok">Bebas</span>
                            @endif
                        </td>
                        <td class="cell-actions max-md:order-6">
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('customer.edit', $c) }}" class="btn btn-ghost btn-icon btn-sm" title="Ubah" aria-label="Ubah"><i data-lucide="pencil"></i></a>
                                @if (auth()->user()->isAdmin())
                                <form method="POST" action="{{ route('customer.destroy', $c) }}" data-danger
                                      data-confirm-title="Hapus {{ $c->nama_customer }}?" data-confirm="Data customer dan foto identitasnya akan dihapus permanen.">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-ghost btn-icon btn-sm hover:!text-danger" title="Hapus" aria-label="Hapus"><i data-lucide="trash-2"></i></button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty"><i data-lucide="users"></i>Tidak ada customer yang cocok.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $customers->links() }}
        </div>
    </div>
@endsection
