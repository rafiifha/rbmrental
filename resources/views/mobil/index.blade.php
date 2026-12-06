@extends('layouts.app')

@section('title', 'Mobil')
@section('heading', 'Armada mobil')
@section('subheading', 'Kelola data, harga, dan ketersediaan mobil.')

@section('actions')
    <a href="{{ route('mobil.create') }}" class="btn btn-primary"><i data-lucide="plus"></i> Tambah mobil</a>
@endsection

@section('content')
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div id="live-tab" data-live-region class="tabs">
            @foreach (['' => 'Semua', 'Tersedia' => 'Tersedia', 'Disewa' => 'Disewa', 'servis' => 'Perlu servis'] as $val => $label)
                <a href="{{ route('mobil.index', array_filter(['status' => $val, 'search' => $search])) }}"
                   data-live class="tab {{ $status === $val ? 'active' : '' }}">{{ $label }}@if ($val === 'servis' && $jumlahServis) <span class="count count-danger">{{ $jumlahServis }}</span>@endif</a>
            @endforeach
        </div>
        <form method="GET" action="{{ route('mobil.index') }}" data-live class="input-group sm:w-80">
            <i data-lucide="search"></i>
            <input id="live-nilai-status" data-live-region type="hidden" name="status" value="{{ $status }}">
            <input type="search" name="search" value="{{ $search }}" class="input" placeholder="Cari merk, plat, warna…">
        </form>
    </div>

    <div id="live-hasil" data-live-region>
    @if ($mobils->isEmpty())
        <div class="card empty"><i data-lucide="car-front"></i>Tidak ada mobil yang cocok.</div>
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($mobils as $m)
                <div class="card group flex flex-col overflow-hidden transition duration-200 hover:-translate-y-0.5 hover:border-neutral-300 hover:shadow-lift">
                    <div class="relative aspect-[4/3] overflow-hidden bg-neutral-100">
                        @if ($m->gambarUrl())
                            <img src="{{ $m->gambarUrl() }}" alt="{{ $m->merk }}" data-preview data-title="{{ $m->merk }} · {{ $m->no_plat }}"
                                 class="size-full cursor-zoom-in object-cover transition duration-500 group-hover:scale-105">
                        @else
                            <div class="grid size-full place-items-center bg-gradient-to-br from-neutral-100 to-brand-soft text-brand/30"><i data-lucide="car-front" class="size-12" stroke-width="1.25"></i></div>
                        @endif
                        <span class="badge absolute left-3 top-3 {{ $m->isTersedia() ? 'badge-ok' : 'badge-info' }}">
                            {{ $m->isTersedia() ? 'Tersedia' : 'Disewa' }}
                        </span>
                        @php $sv = $servis[$m->id_mobil] ?? null; @endphp
                        @if ($sv && $label = \App\Support\Servis::label($sv['level']))
                            <span class="badge absolute right-3 top-3 {{ $sv['level'] === 'jatuh_tempo' ? 'badge-danger' : 'badge-warn' }}">{{ $label }}</span>
                        @endif
                    </div>
                    <div class="flex flex-1 flex-col p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h3 class="truncate font-semibold tracking-tight">{{ $m->merk }}</h3>
                                <p class="plate mt-1">{{ $m->no_plat }}</p>
                            </div>
                            <span class="shrink-0 text-xs text-muted">#{{ $m->id_mobil }}</span>
                        </div>
                        <div class="mt-3 flex gap-4 text-xs text-muted">
                            <span class="inline-flex items-center gap-1.5"><i data-lucide="calendar" class="size-3.5"></i>{{ $m->tahun }}</span>
                            <span class="inline-flex items-center gap-1.5"><i data-lucide="palette" class="size-3.5"></i>{{ $m->warna }}</span>
                        </div>
                        @if ($sv)
                            <div class="mt-3" title="Batas: {{ $sv['batas_hari'] }} hari pakai atau {{ $sv['batas_bulan'] }} bulan sejak servis terakhir">
                                <div class="flex items-center justify-between text-[11px] text-muted">
                                    <span class="inline-flex items-center gap-1"><i data-lucide="wrench" class="size-3"></i> Servis</span>
                                    <span class="tabular-nums {{ $sv['level'] === 'jatuh_tempo' ? 'font-medium text-danger' : '' }}">{{ min($sv['persen'], 999) }}%</span>
                                </div>
                                <div class="mt-1 h-1 overflow-hidden rounded-full bg-neutral-100">
                                    <div class="h-full rounded-full {{ $sv['level'] === 'jatuh_tempo' ? 'bg-danger' : 'bg-brand' }}" style="width: {{ min(100, $sv['persen']) }}%"></div>
                                </div>
                                <p class="mt-1 truncate text-[11px] text-muted">{{ $sv['ket'] }}</p>
                            </div>
                        @endif
                        @if ($next = $m->sewa->first())
                            <a href="{{ route('kalender') }}" class="mt-3 flex items-center gap-2 rounded-lg border border-dashed border-line px-2.5 py-1.5 text-xs text-muted hover:border-brand hover:text-ink">
                                <i data-lucide="calendar-clock" class="size-3.5 shrink-0"></i>
                                <span class="truncate">Booking {{ $next->mulai()->translatedFormat('d M H:i') }}{{ $m->sewa->count() > 1 ? ' +'.($m->sewa->count() - 1).' lagi' : '' }}</span>
                            </a>
                        @endif
                        <div class="mt-auto pt-4">
                        <div class="flex items-end justify-between border-t border-line pt-4">
                            <div>
                                <p class="whitespace-nowrap text-lg font-semibold leading-tight tabular-nums">Rp {{ number_format($m->harga, 0, ',', '.') }}</p>
                                <p class="text-xs text-muted">per hari</p>
                            </div>
                            <div class="-mr-1.5 flex">
                                @if ($m->isTersedia())
                                    
                                @endif
                                <div class="relative" x-data="menu" @click.outside="open = false" @keydown.escape="open = false">
                                    <button type="button" @click="toggle($event)" :aria-expanded="open" class="btn btn-ghost btn-icon btn-sm" title="Catat servis" aria-label="Catat servis"><i data-lucide="wrench"></i></button>
                                    <form x-cloak x-show="open" x-ref="panel" method="POST" action="{{ route('mobil.servis', $m) }}"
                                          class="menu w-72 space-y-3 !p-4">
                                        @csrf
                                        <p class="text-sm font-medium">Catat servis selesai</p>
                                        <div>
                                            <label class="label">Tanggal</label>
                                            <input type="date" name="tanggal" value="{{ today()->format('Y-m-d') }}" max="{{ today()->format('Y-m-d') }}" required class="input h-9">
                                        </div>
                                        <div>
                                            <label class="label">Catatan <span class="font-normal text-muted">(opsional)</span></label>
                                            <input type="text" name="catatan" maxlength="200" class="input h-9" placeholder="Ganti oli, rem…">
                                        </div>
                                        <div>
                                            <label class="label">Biaya <span class="font-normal text-muted">(opsional)</span></label>
                                            <input type="number" name="biaya" min="0" step="1000" class="input h-9" placeholder="0">
                                        </div>
                                        <p class="text-[11px] leading-4 text-muted">Penghitung servis mulai dari nol. Mobil yang sedang ditahan (status Disewa tanpa sewa) otomatis jadi Tersedia.</p>
                                        <button class="btn btn-primary btn-sm w-full" data-loading="Menyimpan...">Simpan</button>
                                    </form>
                                </div>
                                <a href="{{ route('mobil.edit', $m) }}" class="btn btn-ghost btn-icon btn-sm" title="Ubah" aria-label="Ubah"><i data-lucide="pencil"></i></a>
                                @if (auth()->user()->isAdmin())
                                <form method="POST" action="{{ route('mobil.destroy', $m) }}" data-danger data-confirm-title="Hapus {{ $m->merk }}?"
                                      data-confirm="Mobil {{ $m->no_plat }} akan dihapus permanen beserta gambarnya.">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-ghost btn-icon btn-sm hover:!text-danger" title="Hapus" aria-label="Hapus"><i data-lucide="trash-2"></i></button>
                                </form>
                                @endif
                            </div>
                        </div>
                        @if ($m->isTersedia())
                            <a href="{{ route('sewa.create', ['mobil' => $m->id_mobil]) }}" class="btn btn-secondary mt-3 w-full group-hover:border-brand group-hover:bg-brand group-hover:text-white"><i data-lucide="key-round"></i> Sewakan</a>
                        @else
                            <a href="{{ route('kalender') }}" class="btn btn-ghost mt-3 w-full"><i data-lucide="calendar-days"></i> Lihat jadwal</a>
                        @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        @if ($mobils->hasPages())
            <div class="card mt-6">{{ $mobils->links() }}</div>
        @endif
    @endif
    </div>
@endsection
