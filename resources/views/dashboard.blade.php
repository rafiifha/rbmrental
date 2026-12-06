@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Halo, '.\Illuminate\Support\Str::before(auth()->user()->nama_petugas, ' '))
@section('subheading', now()->translatedFormat('l, d F Y'))

@section('actions')
    <a href="{{ route('sewa.create') }}" class="btn btn-primary"><i data-lucide="plus"></i> Sewa baru</a>
@endsection

@section('content')
    @php
        $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
        $maksHari = max(1, collect($polaHari)->max('jumlah'));
        $hariRamai = collect($polaHari)->sortByDesc('jumlah')->first();
        $namaHari = ['Sen' => 'Senin', 'Sel' => 'Selasa', 'Rab' => 'Rabu', 'Kam' => 'Kamis', 'Jum' => 'Jumat', 'Sab' => 'Sabtu', 'Min' => 'Minggu'];
        $perStatus = collect($armada)->countBy('status');
    @endphp

    @if ($perluServis)
        <a href="{{ route('mobil.index', ['status' => 'servis']) }}" class="mb-4 flex items-center gap-2.5 rounded-xl bg-warn-soft px-4 py-3 text-sm font-medium text-warn transition hover:underline">
            <i data-lucide="wrench" class="size-4 shrink-0"></i> <span class="flex-1">{{ $perluServis }} mobil perlu atau segera servis</span> <i data-lucide="arrow-right" class="size-4 shrink-0"></i>
        </a>
    @endif

    {{-- Papan armada: satu pelat = satu mobil --}}
    <section x-data="armada(@js($armada))" class="grid gap-6 rounded-3xl bg-pine p-5 text-white sm:p-7 lg:grid-cols-[minmax(0,1fr)_19rem]">
        @if ($armada)
            <div class="flex flex-col">
                <h2 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ $perStatus['siap'] ?? 0 }} dari {{ count($armada) }} mobil siap disewa</h2>
                <div class="mt-4 flex flex-wrap gap-2" role="group" aria-label="Saring armada">
                    @foreach (['siap' => ['Siap', 'bg-lime'], 'disewa' => ['Disewa', 'bg-sky-300'], 'terlambat' => ['Terlambat', 'bg-red-400'], 'ditahan' => ['Ditahan', 'bg-white/40']] as $key => [$label, $dot])
                        @if ($perStatus[$key] ?? 0)
                            <button type="button" @click="saring('{{ $key }}')" :aria-pressed="filter === '{{ $key }}'"
                                    class="flex h-8 items-center gap-2 rounded-full px-3 text-xs font-medium transition focus-visible:outline-2 focus-visible:outline-lime"
                                    :class="filter === '{{ $key }}' ? 'bg-white text-ink' : 'bg-white/10 hover:bg-white/20'">
                                <span class="size-2 rounded-full {{ $dot }}"></span>{{ $label }} <span class="tabular-nums">{{ $perStatus[$key] }}</span>
                            </button>
                        @endif
                    @endforeach
                </div>
                <div class="-m-1 mt-4 grid max-h-72 grid-cols-2 content-start gap-2.5 overflow-y-auto p-1 sm:grid-cols-3 xl:grid-cols-4">
                    <template x-for="m in mobil" :key="m.id">
                        <button type="button" @click="pilih = m.id" :aria-pressed="pilih === m.id"
                                class="rounded-xl p-3 text-left transition duration-200 hover:-translate-y-0.5 focus-visible:outline-2 focus-visible:outline-lime active:translate-y-0"
                                :class="[pilih === m.id ? 'bg-white/18 ring-2 ring-lime' : 'bg-white/7 hover:bg-white/12', filter && filter !== m.status ? 'opacity-30' : '']">
                            <span class="flex items-center justify-between gap-2">
                                <span class="plate !border-transparent" x-text="m.plat"></span>
                                <span class="size-2.5 shrink-0 rounded-full" :class="{ siap: 'bg-lime', disewa: 'bg-sky-300', terlambat: 'bg-red-400', ditahan: 'bg-white/40' }[m.status]"></span>
                            </span>
                            <span class="mt-2 block truncate text-sm font-medium" x-text="m.merk"></span>
                            <span class="block truncate text-xs text-white/65" x-text="m.singkat"></span>
                        </button>
                    </template>
                </div>

                {{-- Pekerjaan hari ini --}}
                <div class="mt-auto grid grid-cols-2 gap-2.5 border-t border-white/10 pt-5 sm:grid-cols-4">
                    @foreach ([
                        ['Perlu diserahkan', $hariIni['ambil'], 'key-round', route('sewa.index', ['tab' => 'booking']), 'text-amber-300'],
                        ['Kembali hari ini', $hariIni['kembali'], 'undo-2', route('sewa.index'), 'text-sky-300'],
                        ['Terlambat', $hariIni['terlambat'], 'clock', route('sewa.index', ['tab' => 'terlambat']), 'text-red-300'],
                        ['Booking', $jumlahBooking, 'calendar-days', route('kalender'), 'text-lime'],
                    ] as [$label, $nilai, $icon, $url, $warna])
                        <a href="{{ $url }}" class="group rounded-xl p-2.5 transition duration-200 hover:bg-white/8 sm:p-3 focus-visible:outline-2 focus-visible:outline-lime">
                            <span class="flex items-center justify-between">
                                <span class="text-2xl font-semibold tabular-nums tracking-tight {{ $nilai ? '' : 'text-white/40' }}" data-hitung="{{ $nilai }}">{{ $nilai }}</span>
                                <i data-lucide="arrow-up-right" class="size-4 text-white/60 opacity-0 transition group-hover:opacity-100"></i>
                            </span>
                            <span class="mt-0.5 flex items-start gap-1.5 text-xs leading-4 text-white/60">
                                <i data-lucide="{{ $icon }}" class="size-3.5 shrink-0 {{ $nilai ? $warna : '' }}"></i> {{ $label }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>

            <template x-if="terpilih">
                <div class="flex flex-col self-start overflow-hidden rounded-2xl bg-paper text-ink shadow-pop" aria-live="polite">
                    <div class="relative aspect-[16/9] overflow-hidden bg-gradient-to-br from-neutral-100 to-brand-soft">
                        <template x-if="terpilih.img"><img :src="terpilih.img" :alt="terpilih.merk" class="size-full object-cover" x-transition.opacity></template>
                        <template x-if="!terpilih.img">
                            <span class="absolute inset-0 grid place-items-center text-brand/35"><i data-lucide="car-front" class="size-14" stroke-width="1.25"></i></span>
                        </template>
                        <span class="absolute left-3 top-3 inline-flex items-center gap-1.5 rounded-full bg-paper/90 px-2.5 py-1 text-xs font-medium shadow-soft backdrop-blur"
                              :class="{ siap: 'text-brand', disewa: 'text-info', terlambat: 'text-danger', ditahan: 'text-muted' }[terpilih.status]">
                            <span class="size-1.5 rounded-full bg-current"></span>
                            <span x-text="{ siap: 'Siap disewa', disewa: 'Sedang disewa', terlambat: 'Terlambat', ditahan: 'Ditahan' }[terpilih.status]"></span>
                        </span>
                    </div>
                    <div class="p-4">
                        <div class="flex items-start justify-between gap-2">
                            <p class="truncate font-semibold tracking-tight" x-text="terpilih.merk"></p>
                            <span class="plate mt-0.5" x-text="terpilih.plat"></span>
                        </div>
                        <p class="mb-4 mt-1 min-h-10 text-sm" :class="terpilih.status === 'terlambat' ? 'text-danger' : 'text-muted'" x-text="terpilih.detail"></p>
                        <a :href="terpilih.url" class="btn btn-primary w-full" x-text="terpilih.aksi"></a>
                    </div>
                </div>
            </template>
        @else
            <div class="lg:col-span-2">
                <h2 class="text-2xl font-semibold tracking-tight">Belum ada mobil di armada</h2>
                <a href="{{ route('mobil.create') }}" class="btn btn-lime mt-4"><i data-lucide="plus"></i> Tambah mobil</a>
            </div>
        @endif
    </section>

    <div class="mt-6 grid items-start gap-6 xl:grid-cols-5">
        {{-- Jadwal terdekat --}}
        <section class="card xl:col-span-3" x-data="{ tab: '{{ $jatuhTempo->isEmpty() && $booking->isNotEmpty() ? 'ambil' : 'kembali' }}' }">
            <div class="card-header flex-wrap">
                <div class="tabs" role="group" aria-label="Jadwal terdekat">
                    <button type="button" class="tab" :class="tab === 'kembali' && 'active'" :aria-pressed="tab === 'kembali'" @click="tab = 'kembali'">Pengembalian <span class="count">{{ $sewaAktif }}</span></button>
                    <button type="button" class="tab" :class="tab === 'ambil' && 'active'" :aria-pressed="tab === 'ambil'" @click="tab = 'ambil'">Pengambilan <span class="count">{{ $jumlahBooking }}</span></button>
                </div>
                <a :href="tab === 'kembali' ? @js(route('sewa.index')) : @js(route('sewa.index', ['tab' => 'booking']))" class="btn btn-ghost btn-sm">Lihat semua <i data-lucide="arrow-right"></i></a>
            </div>

            <div x-show="tab === 'kembali'">
                @forelse ($jatuhTempo as $s)
                    <div class="flex items-center gap-3 border-b border-line/70 px-5 py-3.5 transition-colors last:border-0 hover:bg-neutral-50 sm:gap-4">
                        <img src="{{ $s->mobil?->gambarUrl() }}" alt="" class="h-11 w-14 shrink-0 rounded-lg bg-neutral-100 object-cover">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">{{ $s->mobil?->merk }}</p>
                            <p class="truncate text-xs text-muted">{{ $s->customer->nama_customer ?? '-' }}</p>
                            <p class="mt-0.5 text-xs sm:hidden {{ $s->terlambat() ? 'font-medium text-danger' : 'text-muted' }}">{{ $s->terlambat() ? 'Terlambat '.$s->batasKembali()->diffForHumans(null, true) : $s->batasKembali()->translatedFormat('d M, H:i') }}</p>
                        </div>
                        <div class="hidden text-right sm:block">
                            <p class="text-sm tabular-nums">{{ $s->batasKembali()->translatedFormat('d M, H:i') }}</p>
                            @if ($s->terlambat())
                                <span class="badge badge-danger mt-0.5">Terlambat {{ $s->batasKembali()->diffForHumans(null, true) }}</span>
                            @else
                                <p class="text-xs text-muted">{{ $s->batasKembali()->diffForHumans() }}</p>
                            @endif
                        </div>
                        <div class="flex shrink-0 items-center gap-1">
                            @if ($wa = \App\Support\WhatsApp::link($s))
                                <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-ghost btn-icon btn-sm {{ $s->terlambat() ? '!text-danger' : '' }}"
                                   title="{{ \App\Support\WhatsApp::label($s) }}" aria-label="{{ \App\Support\WhatsApp::label($s) }}"><i data-lucide="message-circle"></i></a>
                            @endif
                            <a href="{{ route('pengembalian.create', $s) }}" class="btn btn-secondary btn-sm" aria-label="Kembalikan {{ $s->mobil?->merk }}"><i data-lucide="undo-2"></i><span class="hidden md:inline">Kembalikan</span></a>
                        </div>
                    </div>
                @empty
                    <div class="empty"><i data-lucide="inbox"></i>Tidak ada sewa aktif saat ini.</div>
                @endforelse
            </div>

            <div x-show="tab === 'ambil'" x-cloak>
                @forelse ($booking as $s)
                    <div class="flex items-center gap-3 border-b border-line/70 px-5 py-3.5 transition-colors last:border-0 hover:bg-neutral-50 sm:gap-4">
                        <div class="w-14 shrink-0 rounded-lg bg-warn-soft py-1 text-center leading-tight text-warn">
                            <span class="block text-[11px]">{{ $s->mulai()->translatedFormat('M') }}</span>
                            <span class="block text-lg font-semibold leading-5">{{ $s->mulai()->format('j') }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">{{ $s->mobil?->merk }} <span class="font-normal text-muted">{{ $s->customer->nama_customer ?? '-' }}</span></p>
                            <p class="truncate text-xs {{ $s->belumDiambil() ? 'font-medium text-danger' : 'text-muted' }}">
                                {{ $s->mulai()->translatedFormat('l, H:i') }}, {{ $s->belumDiambil() ? 'lewat '.$s->mulai()->diffForHumans(null, true).' dan belum diambil' : $s->mulai()->diffForHumans() }}
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1">
                            @if ($wa = \App\Support\WhatsApp::link($s))
                                <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-ghost btn-icon btn-sm"
                                   title="{{ \App\Support\WhatsApp::label($s) }}" aria-label="{{ \App\Support\WhatsApp::label($s) }}"><i data-lucide="message-circle"></i></a>
                            @endif
                            <form method="POST" action="{{ route('sewa.serahkan', $s) }}" data-confirm-title="Serahkan {{ $s->mobil?->merk }}?"
                                  data-confirm="Mobil diserahkan ke {{ $s->customer->nama_customer ?? 'customer' }}." data-confirm-text="Serahkan">
                                @csrf
                                <button class="btn btn-secondary btn-sm" aria-label="Serahkan {{ $s->mobil?->merk }}"><i data-lucide="key-round"></i><span class="hidden md:inline">Serahkan</span></button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="empty"><i data-lucide="calendar-days"></i>Belum ada booking.</div>
                @endforelse
            </div>
        </section>

        {{-- Pendapatan --}}
        <section class="card flex flex-col xl:col-span-2" x-data="grafikPendapatan(@js($grafik))">
            <div class="card-header">
                <h2 class="card-title">Pendapatan</h2>
                <div class="tabs" role="group" aria-label="Rentang grafik">
                    @foreach ([6, 12] as $n)
                        <button type="button" class="tab !px-2.5 !py-1 !text-xs" :class="rentang === {{ $n }} && 'active'" :aria-pressed="rentang === {{ $n }}" @click="rentang = {{ $n }}; sorot = null">{{ $n }} bulan</button>
                    @endforeach
                </div>
            </div>
            <div class="px-5 pt-5">
                <p class="text-3xl font-semibold tracking-tight" x-text="rupiah(tampil.total)">{{ $rp($pendapatan['masuk']) }}</p>
                <p class="mt-0.5 text-xs text-muted" x-text="tampil.label + ' ' + tampil.tahun + (sorot === null ? ' (bulan ini)' : '')"></p>
            </div>
            <div class="flex h-52 items-stretch px-4 pb-4 pt-4" @mouseleave="sorot = null">
                <template x-for="(b, i) in batang" :key="b.label + b.tahun">
                    <button type="button" class="flex flex-1 flex-col items-center gap-2 rounded-lg outline-none" @mouseenter="sorot = i" @focus="sorot = i" @blur="sorot = null"
                            :aria-label="b.label + ' ' + b.tahun + ': ' + rupiah(b.total)">
                        <span class="flex w-full flex-1 flex-col items-center justify-end gap-1">
                            <span x-show="rentang === 6" class="whitespace-nowrap text-[11px] tabular-nums text-muted" x-text="ringkas(b.total)"></span>
                            <span class="w-full rounded-t transition-[height,background-color] duration-300"
                                  :class="i === (sorot ?? batang.length - 1) ? 'bg-brand' : 'bg-brand/30'"
                                  :style="`height: ${Math.max(1.5, b.total / maks * 82)}%; max-width: ${rentang === 6 ? 24 : 16}px`"></span>
                        </span>
                        <span class="text-[11px]" :class="i === (sorot ?? batang.length - 1) ? 'font-semibold text-ink' : 'text-muted'" x-text="b.label"></span>
                    </button>
                </template>
            </div>
            <dl class="mt-auto space-y-1.5 border-t border-line px-5 py-4 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-muted">Transaksi selesai bulan ini</dt><dd class="font-medium tabular-nums">{{ $pendapatan['transaksi'] }}</dd></div>
                @if ($pendapatan['tertunda'] > 0 || $pendapatan['perubahan'] !== null)
                    <div class="flex justify-between gap-3" title="Sudah masuk + biaya sewa berjalan/booking yang jatuh tempo bulan ini (belum termasuk denda)">
                        <dt class="text-muted">Perkiraan akhir bulan</dt><dd class="font-medium tabular-nums">{{ $rp($pendapatan['perkiraan']) }}</dd>
                    </div>
                @endif
                @if ($pendapatan['perubahan'] !== null)
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">Perkiraan dibanding bulan lalu</dt>
                        <dd class="font-medium tabular-nums {{ $pendapatan['perubahan'] >= 0 ? 'text-brand' : 'text-danger' }}">{{ $pendapatan['perubahan'] >= 0 ? '▲' : '▼' }} {{ abs($pendapatan['perubahan']) }}%</dd>
                    </div>
                @endif
            </dl>
        </section>
    </div>

    <div class="mt-6 grid items-start gap-6 xl:grid-cols-5">
        {{-- Pemakaian armada --}}
        <section class="card overflow-hidden xl:col-span-3">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Pemakaian mobil</h2>
                    <p class="text-xs text-muted">Waktu dibawa customer dan pendapatan, 30 hari terakhir</p>
                </div>
            </div>
            @php $jarang = collect($pemakaian)->where('label', 'Jarang disewa')->count(); @endphp
            @if ($jarang)
                <p class="border-b border-line bg-neutral-50 px-5 py-2.5 text-xs text-neutral-700">
                    {{ $jarang }} mobil dipakai kurang dari {{ \App\Support\Statistik::JARANG }}% waktu. Pertimbangkan promo atau cek apakah mobil sedang bermasalah.
                </p>
            @endif
            <div class="max-h-96 overflow-y-auto">
                @forelse ($pemakaian as $p)
                    <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1.5 border-b border-line/70 px-5 py-3 last:border-0 sm:grid-cols-[minmax(0,13rem)_minmax(0,1fr)_6.5rem]">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium">{{ $p['mobil']->merk }}</p>
                            <p class="mt-0.5 flex items-center gap-2 text-xs text-muted"><span class="plate">{{ $p['mobil']->no_plat }}</span> {{ $p['label'] }}</p>
                        </div>
                        <div class="order-last col-span-2 flex items-center gap-3 sm:order-none sm:col-span-1" title="{{ $p['hari'] }} hari dipakai dari 30 hari">
                            <div class="h-2 flex-1 overflow-hidden rounded-full bg-brand/12">
                                <div class="h-full rounded-full bg-brand" style="width: {{ $p['persen'] }}%"></div>
                            </div>
                            <span class="w-10 text-right text-sm font-medium tabular-nums">{{ round($p['persen']) }}%</span>
                        </div>
                        <p class="text-right text-sm tabular-nums text-muted">{{ $p['pendapatan'] ? $rp($p['pendapatan']) : '—' }}</p>
                    </div>
                @empty
                    <div class="empty"><i data-lucide="car-front"></i>Belum ada mobil.</div>
                @endforelse
            </div>
        </section>

        {{-- Pola hari --}}
        <section class="card xl:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="card-title">{{ $hariRamai['jumlah'] > 0 ? 'Paling ramai hari '.$namaHari[$hariRamai['label']] : 'Hari paling ramai' }}</h2>
                    <p class="text-xs text-muted">Jumlah sewa menurut hari mulai, 12 bulan terakhir</p>
                </div>
            </div>
            @if ($hariRamai['jumlah'] > 0)
                <div class="space-y-2.5 p-5">
                    @foreach ($polaHari as $h)
                        <div class="grid grid-cols-[3.5rem_minmax(0,1fr)_2rem] items-center gap-3 text-sm">
                            <span class="{{ $h === $hariRamai ? 'font-semibold' : 'text-muted' }}">{{ $namaHari[$h['label']] }}</span>
                            <span class="h-4"><span class="block h-full rounded-r {{ $h === $hariRamai ? 'bg-brand' : 'bg-brand/30' }}" style="width: {{ $h['jumlah'] / $maksHari * 100 }}%"></span></span>
                            <span class="text-right tabular-nums">{{ $h['jumlah'] }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="empty"><i data-lucide="calendar-days"></i>Belum ada data.</div>
            @endif
        </section>
    </div>
@endsection
