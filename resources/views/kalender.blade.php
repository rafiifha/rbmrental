@extends('layouts.app')

@section('title', 'Kalender')
@section('heading', 'Kalender armada')
@section('subheading', $awal->translatedFormat('d M').' – '.$akhir->copy()->subDay()->translatedFormat('d M Y').' · klik area kosong untuk membuat booking')

@section('actions')
    <div class="inline-flex rounded-xl border border-line bg-paper p-1">
        <a href="{{ route('kalender', ['mulai' => $awal->copy()->subDays(7)->format('Y-m-d')]) }}" class="btn btn-ghost btn-icon btn-sm" aria-label="Minggu sebelumnya"><i data-lucide="chevron-left"></i></a>
        <a href="{{ route('kalender') }}" class="btn btn-ghost btn-sm">Hari ini</a>
        <a href="{{ route('kalender', ['mulai' => $awal->copy()->addDays(7)->format('Y-m-d')]) }}" class="btn btn-ghost btn-icon btn-sm" aria-label="Minggu berikutnya"><i data-lucide="chevron-right"></i></a>
    </div>
    <a href="{{ route('sewa.create') }}" class="btn btn-primary"><i data-lucide="plus"></i> Sewa baru</a>
@endsection

@section('content')
    <div class="card overflow-hidden" @scroll.window="info = null" x-data="{
        info: null, q: '',
        lihat(e, data) {
            const r = e.currentTarget.getBoundingClientRect();
            const bawah = r.bottom + 160 < innerHeight;
            this.info = { ...data, gaya: `left:${Math.max(8, Math.min(r.left, innerWidth - 272))}px;` + (bawah ? `top:${r.bottom + 8}px` : `bottom:${innerHeight - r.top + 8}px`) };
        },
    }">
        <div class="overflow-x-auto">
            <div class="min-w-[960px]">
                {{-- Header hari --}}
                <div class="flex border-b border-line bg-neutral-50/70">
                    <div class="sticky left-0 z-30 flex w-40 shrink-0 items-center border-r border-line bg-neutral-50 px-3 sm:w-56">
                        <input type="search" x-model="q" class="input !h-8 !px-2.5 !text-xs" placeholder="Cari mobil…" aria-label="Cari mobil">
                    </div>
                    <div class="grid flex-1" style="grid-template-columns: repeat({{ $hari->count() }}, minmax(0, 1fr))">
                        @foreach ($hari as $h)
                            <div class="border-l border-line px-1 py-2 text-center {{ $h->isToday() ? 'bg-brand text-white' : ($h->isWeekend() ? 'bg-neutral-100/70' : '') }}">
                                <p class="text-[11px] {{ $h->isToday() ? 'text-white/80' : 'text-muted' }}">{{ $h->translatedFormat('D') }}</p>
                                <p class="text-sm font-semibold tabular-nums">{{ $h->format('j') }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Baris mobil --}}
                @foreach ($mobils as $m)
                    <div class="flex border-b border-line/70 last:border-0" x-show="!q || @js(mb_strtolower($m->merk.' '.$m->no_plat)).includes(q.toLowerCase())">
                        <div class="sticky left-0 z-30 flex w-40 shrink-0 items-center gap-3 border-r border-line bg-paper px-3 py-3 sm:w-56 sm:px-4">
                            <img src="{{ $m->gambarUrl() }}" alt="" class="hidden size-9 shrink-0 rounded-lg border sm:block border-line bg-neutral-100 object-cover">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium">{{ $m->merk }}</p>
                                <p class="mt-0.5 flex items-center gap-1.5 text-[11px] text-muted"><span class="plate">{{ $m->no_plat }}</span> {{ $utilisasi[$m->id_mobil] }}%</p>
                            </div>
                        </div>

                        <div class="relative flex-1">
                            {{-- Sel hari (klik untuk booking) --}}
                            <div class="absolute inset-0 grid" style="grid-template-columns: repeat({{ $hari->count() }}, minmax(0, 1fr))">
                                @foreach ($hari as $h)
                                    @if ($h->copy()->endOfDay()->isPast())
                                        <div class="border-l border-line/70 bg-[repeating-linear-gradient(135deg,transparent,transparent_6px,rgb(0_0_0/0.025)_6px,rgb(0_0_0/0.025)_7px)]"></div>
                                    @else
                                        <a href="{{ route('sewa.create', ['mobil' => $m->id_mobil, 'tanggal' => $h->format('Y-m-d')]) }}"
                                           class="group border-l border-line/70 transition hover:bg-brand-soft {{ $h->isWeekend() ? 'bg-neutral-50' : '' }}"
                                           title="Booking {{ $m->merk }} mulai {{ $h->translatedFormat('d M') }}">
                                            <span class="hidden h-full items-center justify-center text-neutral-400 group-hover:flex"><i data-lucide="plus" class="size-4"></i></span>
                                        </a>
                                    @endif
                                @endforeach
                            </div>

                            @if ($posisiSekarang !== null)
                                <div class="pointer-events-none absolute inset-y-0 z-10 w-px bg-brand" style="left: {{ $posisiSekarang }}%"></div>
                            @endif

                            {{-- Bar sewa --}}
                            <div class="pointer-events-none relative h-16">
                                @foreach ($bars[$m->id_mobil] ?? [] as $b)
                                    @php
                                        $s = $b['sewa'];
                                        $gaya = match (true) {
                                            $s->terlambat(), $s->belumDiambil() => 'bg-danger text-white',
                                            $s->isBerjalan() => 'bg-info text-white',
                                            $s->isDipesan() => 'bg-warn-soft text-warn border-2 border-dashed border-warn/60',
                                            default => 'bg-neutral-200 text-neutral-600',
                                        };
                                        $url = $s->isBerjalan() ? route('pengembalian.create', $s) : ($s->isDipesan() ? route('sewa.edit', $s) : route('laporan.index', ['search' => $s->id_sewa]));
                                        $detail = [
                                            'id' => $s->id_sewa, 'status' => $s->statusLabel(), 'nama' => $s->customer->nama_customer ?? '-',
                                            'mulai' => $s->mulai()->translatedFormat('D, d M H:i'), 'selesai' => $s->batasKembali()->translatedFormat('D, d M H:i'),
                                        ];
                                    @endphp
                                    <a href="{{ $url }}"
                                       class="pointer-events-auto absolute top-3 flex h-10 items-center gap-1.5 overflow-hidden px-2.5 text-xs font-medium shadow-soft transition hover:z-20 hover:shadow-pop {{ $gaya }}
                                              {{ $b['potongKiri'] ? 'rounded-l-none' : 'rounded-l-lg' }} {{ $b['potongKanan'] ? 'rounded-r-none' : 'rounded-r-lg' }}"
                                       style="left: {{ $b['left'] }}%; width: {{ $b['width'] }}%"
                                       @mouseenter="lihat($event, @js($detail))" @focus="lihat($event, @js($detail))" @mouseleave="info = null" @blur="info = null"
                                       aria-label="{{ implode(', ', $detail) }}">
                                        <span class="truncate">{{ $s->customer->nama_customer ?? '-' }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-x-6 gap-y-2 border-t border-line px-5 py-3 text-xs text-muted">
            <span class="flex items-center gap-2"><span class="h-3 w-6 rounded bg-info"></span>Berjalan</span>
            <span class="flex items-center gap-2"><span class="h-3 w-6 rounded border-2 border-dashed border-warn/60 bg-warn-soft"></span>Booking</span>
            <span class="flex items-center gap-2"><span class="h-3 w-6 rounded bg-danger"></span>Terlambat / belum diambil</span>
            <span class="flex items-center gap-2"><span class="h-3 w-6 rounded bg-neutral-200"></span>Selesai</span>
            <span class="flex items-center gap-2"><span class="h-3 w-px bg-brand"></span>Sekarang</span>
            <span class="ml-auto">% = utilisasi mobil dalam {{ $hari->count() }} hari ini</span>
        </div>

        {{-- Detail saat bar diarahkan --}}
        <div x-cloak x-show="info" class="menu pointer-events-none w-64 !p-4" :style="info?.gaya">
            <p class="text-sm font-semibold" x-text="info?.nama"></p>
            <p class="text-xs text-muted"><span x-text="info?.status"></span>, <span x-text="info?.id"></span></p>
            <dl class="mt-3 space-y-1 text-xs">
                <div class="flex justify-between gap-3"><dt class="text-muted">Ambil</dt><dd class="font-medium" x-text="info?.mulai"></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-muted">Kembali</dt><dd class="font-medium" x-text="info?.selesai"></dd></div>
            </dl>
        </div>
    </div>
@endsection
