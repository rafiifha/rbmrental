@extends('layouts.app')

@section('title', 'Log aktivitas')
@section('heading', 'Log aktivitas')
@section('subheading', 'Siapa melakukan apa dan kapan. Tercatat otomatis dan tidak bisa diubah dari aplikasi.')

@section('content')
    <form method="GET" action="{{ route('aktivitas') }}" data-live class="card mb-6 grid grid-cols-2 gap-3 p-4 sm:gap-4 lg:grid-cols-4 lg:items-end">
        <div class="col-span-2">
            <label class="label text-xs" for="search">Cari</label>
            <div class="input-group">
                <i data-lucide="search"></i>
                <input id="search" type="search" name="search" value="{{ $filter['search'] }}" class="input" placeholder="ID sewa, nama, plat…">
            </div>
        </div>
        <div>
            <label class="label text-xs" for="petugas">Petugas</label>
            <select id="petugas" name="petugas" class="input">
                <option value="">Semua</option>
                @foreach ($petugas as $p)
                    <option value="{{ $p->id_petugas }}" @selected((int) ($filter['petugas'] ?? 0) === $p->id_petugas)>{{ $p->nama_petugas }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label text-xs" for="jenis">Jenis</label>
            <select id="jenis" name="jenis" class="input">
                <option value="">Semua</option>
                @foreach ($kelompok as $key => [$label])
                    <option value="{{ $key }}" @selected(($filter['jenis'] ?? null) === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label text-xs" for="dari">Dari</label>
            <input id="dari" type="date" name="dari" value="{{ $filter['dari'] ?? '' }}" class="input">
        </div>
        <div>
            <label class="label text-xs" for="sampai">Sampai</label>
            <input id="sampai" type="date" name="sampai" value="{{ $filter['sampai'] ?? '' }}" class="input">
        </div>
        <div id="live-terapkan" data-live-region class="col-span-2 flex gap-2">
            <button class="btn btn-primary flex-1"><i data-lucide="sliders-horizontal"></i> Terapkan</button>
            @if (array_filter($filter))
                <a href="{{ route('aktivitas') }}" class="btn btn-ghost btn-icon" title="Reset" aria-label="Reset filter"><i data-lucide="rotate-ccw"></i></a>
            @endif
        </div>
    </form>

    <div id="live-hasil" data-live-region class="card">
        <div class="table-wrap">
            <table class="table table-cards">
                <thead>
                <tr><th>Waktu</th><th>Petugas</th><th>Aktivitas</th><th>Keterangan</th><th></th></tr>
                </thead>
                <tbody>
                @forelse ($log as $l)
                    <tr x-data="{ buka: false }">
                        <td class="whitespace-nowrap text-xs max-md:order-2 max-md:text-right">
                            <p class="font-medium tabular-nums" title="{{ $l->created_at?->translatedFormat('l, d F Y H:i:s') }}">{{ $l->created_at?->translatedFormat('d M, H:i') }}</p>
                            <p class="text-muted">{{ $l->created_at?->diffForHumans() }}</p>
                        </td>
                        <td class="whitespace-nowrap max-md:order-3">
                            <p class="font-medium">{{ $l->nama_petugas ?? '—' }}</p>
                            @if ($l->ip)<p class="font-mono text-[11px] text-muted">{{ $l->ip }}</p>@endif
                        </td>
                        <td class="max-md:order-1">
                            <span class="badge {{ $l->badge() }}">{{ $l->label() }}</span>
                        </td>
                        <td class="max-md:order-4 max-md:col-span-2">
                            <p class="max-w-xl">{{ $l->keterangan }}</p>
                            @if ($l->rincian)
                                <button type="button" class="mt-1 text-xs font-medium text-brand hover:underline" @click="buka = !buka"
                                        x-text="buka ? 'Sembunyikan rincian' : 'Lihat rincian ({{ count($l->rincian) }})'"></button>
                                <dl x-show="buka" x-cloak class="mt-2 grid max-w-xl grid-cols-[auto_1fr] gap-x-4 gap-y-1 rounded-xl bg-neutral-50 px-3 py-2.5 text-xs">
                                    @foreach ($l->rincian as $k => $v)
                                        <dt class="text-muted">{{ $k }}</dt>
                                        <dd class="tabular-nums">
                                            @if (is_array($v))
                                                <span class="text-muted line-through">{{ $v[0] }}</span> <span class="text-muted">→</span> <span class="font-medium">{{ $v[1] }}</span>
                                            @else
                                                {{ $v }}
                                            @endif
                                        </dd>
                                    @endforeach
                                </dl>
                            @endif
                        </td>
                        <td class="text-right max-md:order-5 max-md:col-span-2 max-md:text-left max-md:empty:hidden">
                            @if ($url = $l->url())
                                <a href="{{ $url }}" class="btn btn-ghost btn-sm whitespace-nowrap">Buka <i data-lucide="arrow-up-right"></i></a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty"><i data-lucide="history"></i>Belum ada aktivitas pada filter ini.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $log->links() }}</div>
    </div>
@endsection
