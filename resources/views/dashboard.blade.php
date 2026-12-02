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
        $maks = max(1, collect($grafik)->max('total'));
        $maksHari = max(1, collect($polaHari)->max('jumlah'));
        $hariRamai = collect($polaHari)->sortByDesc('jumlah')->first();
        $namaHari = ['Sen' => 'Senin', 'Sel' => 'Selasa', 'Rab' => 'Rabu', 'Kam' => 'Kamis', 'Jum' => 'Jumat', 'Sab' => 'Sabtu', 'Min' => 'Minggu'];
        $tugas = array_sum($hariIni);
    @endphp

    @if ($perluServis)
        <a href="{{ route('mobil.index', ['status' => 'servis']) }}" class="mb-3 flex items-center gap-2 rounded-xl border border-red-200 bg-red-50/60 px-5 py-2.5 text-sm text-danger hover:underline">
            <i data-lucide="wrench" class="size-4"></i> {{ $perluServis }} mobil perlu atau segera servis. Lihat daftarnya
        </a>
    @endif

    {{-- Ringkasan pekerjaan hari ini --}}
    <div class="mb-6 flex flex-wrap items-center gap-x-5 gap-y-2 rounded-xl border border-line bg-paper px-5 py-3 text-sm">
        <span class="font-medium">Hari ini</span>
        @if ($tugas === 0)
            <span class="text-muted">Tidak ada pengambilan atau pengembalian yang perlu ditangani.</span>
        @else
            <a href="{{ route('sewa.index', ['tab' => 'booking']) }}" class="flex items-center gap-1.5 hover:underline">
                <i data-lucide="key-round" class="size-4 text-muted"></i> <strong class="tabular-nums">{{ $hariIni['ambil'] }}</strong> perlu diserahkan
            </a>
            <a href="{{ route('sewa.index') }}" class="flex items-center gap-1.5 hover:underline">
                <i data-lucide="undo-2" class="size-4 text-muted"></i> <strong class="tabular-nums">{{ $hariIni['kembali'] }}</strong> dijadwalkan kembali
            </a>
            <a href="{{ route('sewa.index', ['tab' => 'terlambat']) }}" class="flex items-center gap-1.5 hover:underline {{ $hariIni['terlambat'] ? 'font-medium text-danger' : '' }}">
                <i data-lucide="clock" class="size-4 {{ $hariIni['terlambat'] ? '' : 'text-muted' }}"></i> <strong class="tabular-nums">{{ $hariIni['terlambat'] }}</strong> terlambat
            </a>
        @endif
    </div>

    {{-- Statistik --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <a href="{{ route('mobil.index', ['status' => 'Tersedia']) }}" class="card group p-5 transition hover:border-neutral-300">
            <div class="flex items-center justify-between text-sm text-muted">
                Mobil tersedia <i data-lucide="car-front" class="size-4"></i>
            </div>
            <p class="stat-value">{{ $mobilTersedia }}<span class="text-base font-normal text-muted"> / {{ $totalMobil }}</span></p>
            <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-neutral-100">
                <div class="h-full rounded-full bg-ink" style="width: {{ $totalMobil ? round($mobilTersedia / $totalMobil * 100) : 0 }}%"></div>
            </div>
        </a>
        <a href="{{ route('sewa.index') }}" class="card p-5 transition hover:border-neutral-300">
            <div class="flex items-center justify-between text-sm text-muted">Sewa aktif <i data-lucide="key-round" class="size-4"></i></div>
            <p class="stat-value">{{ $sewaAktif }}</p>
            <p class="mt-2 text-xs {{ $terlambat ? 'font-medium text-danger' : 'text-muted' }}">
                {{ $terlambat ? $terlambat.' terlambat dikembalikan' : 'Tidak ada yang terlambat' }}
            </p>
        </a>
        <a href="{{ route('laporan.index', ['status' => 'Selesai', 'dari' => now()->startOfMonth()->format('Y-m-d')]) }}" class="card p-5 transition hover:border-neutral-300">
            <div class="flex items-center justify-between text-sm text-muted">Pendapatan bulan ini <i data-lucide="wallet" class="size-4"></i></div>
            <p class="stat-value">{{ $rp($pendapatan['masuk']) }}</p>
            <p class="mt-2 text-xs text-muted">{{ $pendapatan['transaksi'] }} transaksi selesai</p>
            @if ($pendapatan['tertunda'] > 0 || $pendapatan['perubahan'] !== null)
                <p class="mt-1 text-xs text-muted" title="Sudah masuk + biaya sewa berjalan/booking yang jatuh tempo bulan ini (belum termasuk denda)">
                    Perkiraan akhir bulan <span class="font-medium text-ink tabular-nums">{{ $rp($pendapatan['perkiraan']) }}</span>
                    @if ($pendapatan['perubahan'] !== null)
                        · {{ $pendapatan['perubahan'] >= 0 ? '▲' : '▼' }} {{ abs($pendapatan['perubahan']) }}% vs bulan lalu
                    @endif
                </p>
            @endif
        </a>
        <a href="{{ route('sewa.index', ['tab' => 'booking']) }}" class="card p-5 transition hover:border-neutral-300">
            <div class="flex items-center justify-between text-sm text-muted">Booking <i data-lucide="calendar-days" class="size-4"></i></div>
            <p class="stat-value">{{ $jumlahBooking }}</p>
            <p class="mt-2 text-xs text-muted">
                @if ($booking->first())
                    Berikutnya {{ $booking->first()->mulai()->diffForHumans() }}
                @else
                    Belum ada booking
                @endif
            </p>
        </a>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
        {{-- Jatuh tempo --}}
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Jatuh tempo terdekat</h2>
                    <p class="text-xs text-muted">Sewa aktif, diurutkan dari batas kembali paling dekat</p>
                </div>
                <a href="{{ route('sewa.index') }}" class="btn btn-ghost btn-sm">Semua <i data-lucide="arrow-up-right"></i></a>
            </div>
            @forelse ($jatuhTempo as $s)
                <div class="flex items-center gap-4 border-b border-line/70 px-5 py-3.5 last:border-0">
                    <img src="{{ $s->mobil?->gambarUrl() }}" alt="" class="size-11 shrink-0 rounded-lg border border-line bg-neutral-100 object-cover">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium">{{ $s->mobil?->merk }} <span class="font-normal text-muted">· {{ $s->mobil?->no_plat }}</span></p>
                        <p class="truncate text-xs text-muted">{{ $s->customer->nama_customer ?? '-' }} · {{ $s->id_sewa }}</p>
                    </div>
                    <div class="hidden text-right sm:block">
                        <p class="text-sm tabular-nums">{{ $s->batasKembali()->translatedFormat('d M, H:i') }}</p>
                        @if ($s->terlambat())
                            <span class="badge badge-danger mt-0.5">Terlambat {{ $s->batasKembali()->diffForHumans(null, true) }}</span>
                        @else
                            <p class="text-xs text-muted">{{ $s->batasKembali()->diffForHumans() }}</p>
                        @endif
                    </div>
                    @if ($wa = \App\Support\WhatsApp::link($s))
                        <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-ghost btn-icon btn-sm {{ $s->terlambat() ? '!text-danger' : '' }}"
                           title="{{ \App\Support\WhatsApp::label($s) }}" aria-label="{{ \App\Support\WhatsApp::label($s) }}"><i data-lucide="message-circle"></i></a>
                    @endif
                    <a href="{{ route('pengembalian.create', $s) }}" class="btn btn-secondary btn-sm"><i data-lucide="undo-2"></i><span class="hidden md:inline">Kembalikan</span></a>
                </div>
            @empty
                <div class="empty"><i data-lucide="inbox"></i>Tidak ada sewa aktif saat ini.</div>
            @endforelse
        </div>

        {{-- Booking terdekat --}}
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Pengambilan terdekat</h2>
                    <p class="text-xs text-muted">Booking yang akan diambil customer</p>
                </div>
                <a href="{{ route('kalender') }}" class="btn btn-ghost btn-sm">Kalender <i data-lucide="arrow-up-right"></i></a>
            </div>
            @forelse ($booking as $s)
                <div class="flex items-center gap-4 border-b border-line/70 px-5 py-3.5 last:border-0">
                    <div class="grid w-12 shrink-0 place-items-center rounded-lg border border-dashed border-ink py-1 text-center leading-tight">
                        <span class="text-[10px] uppercase text-muted">{{ $s->mulai()->translatedFormat('M') }}</span>
                        <span class="text-lg font-semibold tabular-nums">{{ $s->mulai()->format('j') }}</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium">{{ $s->mobil?->merk }} <span class="font-normal text-muted">· {{ $s->customer->nama_customer ?? '-' }}</span></p>
                        <p class="truncate text-xs {{ $s->belumDiambil() ? 'font-medium text-danger' : 'text-muted' }}">
                            {{ $s->mulai()->translatedFormat('l, H:i') }} · {{ $s->belumDiambil() ? 'lewat '.$s->mulai()->diffForHumans(null, true).', belum diambil' : $s->mulai()->diffForHumans() }}
                        </p>
                    </div>
                    @if ($wa = \App\Support\WhatsApp::link($s))
                        <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-ghost btn-icon btn-sm"
                           title="{{ \App\Support\WhatsApp::label($s) }}" aria-label="{{ \App\Support\WhatsApp::label($s) }}"><i data-lucide="message-circle"></i></a>
                    @endif
                    <form method="POST" action="{{ route('sewa.serahkan', $s) }}" data-confirm-title="Serahkan {{ $s->mobil?->merk }}?"
                          data-confirm="Mobil diserahkan ke {{ $s->customer->nama_customer ?? 'customer' }}." data-confirm-text="Serahkan">
                        @csrf
                        <button class="btn btn-secondary btn-sm"><i data-lucide="key-round"></i><span class="hidden md:inline">Serahkan</span></button>
                    </form>
                </div>
            @empty
                <div class="empty"><i data-lucide="calendar-days"></i>Belum ada booking.</div>
            @endforelse
        </div>
        </div>

        {{-- Grafik pendapatan --}}
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Pendapatan</h2>
                    <p class="text-xs text-muted">6 bulan terakhir</p>
                </div>
                <i data-lucide="trending-up" class="size-4 text-muted"></i>
            </div>
            <div class="flex h-56 items-end gap-3 px-5 pb-4 pt-6">
                @foreach ($grafik as $g)
                    <div class="group flex h-full flex-1 flex-col items-center justify-end gap-2">
                        <div class="relative w-full flex-1 flex items-end">
                            <div class="w-full rounded-md transition-all {{ $loop->last ? 'bg-ink' : 'bg-neutral-200 group-hover:bg-neutral-400' }}"
                                 style="height: {{ max(2, $g['total'] / $maks * 100) }}%"></div>
                            <span class="pointer-events-none absolute -top-7 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-md bg-ink px-2 py-1 text-[11px] text-white opacity-0 transition group-hover:opacity-100">
                                {{ $rp($g['total']) }}
                            </span>
                        </div>
                        <span class="text-[11px] text-muted">{{ $g['label'] }}</span>
                    </div>
                @endforeach
            </div>
            <div class="border-t border-line px-5 py-4">
                <div class="mb-3 flex items-baseline justify-between gap-2">
                    <p class="text-xs font-medium uppercase tracking-wider text-muted">Hari paling ramai</p>
                    <p class="text-[11px] text-muted">mulai sewa, 12 bulan</p>
                </div>
                @if ($hariRamai['jumlah'] > 0)
                    <div class="flex h-24 items-end gap-2">
                        @foreach ($polaHari as $h)
                            <div class="group flex h-full flex-1 flex-col items-center justify-end gap-1.5">
                                <div class="relative flex w-full flex-1 items-end">
                                    <div class="w-full rounded-t {{ $h['jumlah'] === $hariRamai['jumlah'] ? 'bg-ink' : 'bg-neutral-200 group-hover:bg-neutral-400' }}"
                                         style="height: {{ max(3, $h['jumlah'] / $maksHari * 100) }}%"></div>
                                    <span class="pointer-events-none absolute -top-6 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-md bg-ink px-1.5 py-0.5 text-[11px] text-white opacity-0 transition group-hover:opacity-100">{{ $h['jumlah'] }} sewa</span>
                                </div>
                                <span class="text-[11px] text-muted">{{ $h['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-3 text-xs text-muted">Paling ramai hari <span class="font-medium text-ink">{{ $namaHari[$hariRamai['label']] }}</span>. Siapkan armada &amp; petugas lebih di hari ini.</p>
                @else
                    <p class="text-sm text-muted">Belum ada data.</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Pemakaian armada --}}
    <div class="card mt-6">
        <div class="card-header">
            <div>
                <h2 class="card-title">Pemakaian mobil</h2>
                <p class="text-xs text-muted">Persentase waktu dibawa customer dalam 30 hari terakhir · pendapatan dari sewa yang selesai</p>
            </div>
            <i data-lucide="gauge" class="size-4 text-muted"></i>
        </div>
        @php $jarang = collect($pemakaian)->where('label', 'Jarang disewa')->count(); @endphp
        @if ($jarang)
            <p class="border-b border-line bg-neutral-50 px-5 py-2.5 text-xs text-neutral-700">
                {{ $jarang }} mobil dipakai kurang dari {{ \App\Support\Statistik::JARANG }}% waktu. Pertimbangkan promo/harga lebih rendah, atau cek apakah mobil sedang bermasalah.
            </p>
        @endif
        <div class="max-h-96 overflow-y-auto">
            @forelse ($pemakaian as $p)
                <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1.5 border-b border-line/70 px-5 py-3 last:border-0 sm:grid-cols-[minmax(0,14rem)_minmax(0,1fr)_7rem]">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium">{{ $p['mobil']->merk }}
                            @if ($p['label'])
                                <span class="badge ml-1 !py-0 !text-[10px] {{ $p['label'] === 'Laris' ? 'badge-dark' : 'badge-light' }}">{{ $p['label'] }}</span>
                            @endif
                        </p>
                        <p class="font-mono text-xs text-muted">{{ $p['mobil']->no_plat }}</p>
                    </div>
                    <div class="order-last col-span-2 flex items-center gap-3 sm:order-none sm:col-span-1" title="{{ $p['hari'] }} hari dipakai dari 30 hari">
                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-neutral-100">
                            <div class="h-full rounded-full bg-ink" style="width: {{ $p['persen'] }}%"></div>
                        </div>
                        <span class="w-12 text-right text-sm font-medium tabular-nums">{{ round($p['persen']) }}%</span>
                    </div>
                    <p class="text-right text-sm tabular-nums text-muted">{{ $p['pendapatan'] ? $rp($p['pendapatan']) : '—' }}</p>
                </div>
            @empty
                <div class="empty"><i data-lucide="car-front"></i>Belum ada mobil.</div>
            @endforelse
        </div>
    </div>
@endsection
