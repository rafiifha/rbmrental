@extends('layouts.app')

@section('title', 'Laporan')
@section('heading', 'Laporan transaksi')
@section('subheading', 'Riwayat seluruh transaksi sewa.')

@section('actions')
    <a id="live-csv" data-live-region href="{{ route('laporan.csv', request()->query()) }}" class="btn btn-secondary"><i data-lucide="file-spreadsheet"></i> Unduh Excel (CSV)</a>
    <button type="button" onclick="window.print()" class="btn btn-secondary"><i data-lucide="printer"></i> Cetak</button>
@endsection

@section('content')
    @php($rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.'))

    <form method="GET" action="{{ route('laporan.index') }}" data-live class="card mb-6 grid grid-cols-2 gap-3 p-4 print:hidden sm:gap-4 lg:grid-cols-[1fr_auto_auto_auto_auto] lg:items-end">
        <div class="col-span-2 sm:col-span-1">
            <label class="label text-xs" for="search">Cari</label>
            <div class="input-group">
                <i data-lucide="search"></i>
                <input id="search" type="search" name="search" value="{{ $search }}" class="input" placeholder="ID, customer, mobil, plat…">
            </div>
        </div>
        <div class="col-span-2 sm:col-span-1">
            <label class="label text-xs" for="status">Status</label>
            <select id="status" name="status" class="input lg:w-40">
                <option value="">Semua</option>
                <option value="Selesai" @selected($status === 'Selesai')>Selesai</option>
                <option value="Tidak Selesai" @selected($status === 'Tidak Selesai')>Berjalan</option>
                <option value="Dipesan" @selected($status === 'Dipesan')>Booking</option>
                <option value="Batal" @selected($status === 'Batal')>Batal</option>
            </select>
        </div>
        <div>
            <label class="label text-xs" for="dari">Dari</label>
            <input id="dari" type="date" name="dari" value="{{ $dari }}" class="input">
        </div>
        <div>
            <label class="label text-xs" for="sampai">Sampai</label>
            <input id="sampai" type="date" name="sampai" value="{{ $sampai }}" class="input">
        </div>
        <div id="live-terapkan" data-live-region class="col-span-2 flex gap-2 lg:col-span-1">
            <button class="btn btn-primary flex-1"><i data-lucide="sliders-horizontal"></i> Terapkan</button>
            @if ($search || $status || $dari || $sampai)
                <a href="{{ route('laporan.index') }}" class="btn btn-ghost btn-icon" title="Reset" aria-label="Reset filter"><i data-lucide="rotate-ccw"></i></a>
            @endif
        </div>
    </form>

    <div id="live-ringkasan" data-live-region class="mb-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        @foreach ([
            ['Transaksi', number_format($ringkasan->jumlah, 0, ',', '.'), 'receipt'],
            ['Biaya sewa', $rp($ringkasan->sewa), 'car-front'],
            ['Denda & kerusakan', $rp($ringkasan->denda + $ringkasan->kerusakan), 'timer'],
            ['Total pendapatan', $rp($ringkasan->sewa + $ringkasan->denda + $ringkasan->kerusakan), 'wallet'],
        ] as [$label, $value, $icon])
            <div class="card p-4 sm:p-5 {{ $loop->last ? '!bg-pine !border-pine text-white' : '' }}">
                <div class="flex items-center justify-between gap-2 text-xs sm:text-sm {{ $loop->last ? 'text-neutral-400' : 'text-muted' }}">
                    {{ $label }} <i data-lucide="{{ $icon }}" class="size-4"></i>
                </div>
                <p class="stat-value max-sm:text-lg">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <div id="live-hasil" data-live-region class="card">
        <div class="table-wrap">
            <table class="table table-cards">
                <thead>
                <tr>
                    <th>ID Sewa</th><th>Customer &amp; mobil</th><th>Periode</th>
                    <th class="text-right md:max-[90rem]:hidden">Sewa</th><th class="text-right md:max-[90rem]:hidden">Denda</th><th class="text-right">Total</th><th>Status</th>
                    <th class="print:hidden"></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($sewas as $s)
                    <tr>
                        <td class="font-mono text-xs font-medium max-md:order-3 max-md:self-center">{{ $s->id_sewa }}</td>
                        <td class="min-w-40 max-md:order-1">
                            <p class="font-medium">{{ $s->customer->nama_customer ?? '—' }}</p>
                            <p class="text-xs text-muted">{{ $s->mobil?->merk ?? '—' }} · <span class="plate whitespace-nowrap">{{ $s->mobil?->no_plat }}</span></p>
                        </td>
                        <td class="whitespace-nowrap text-xs max-md:order-5 max-md:col-span-2" data-label="Periode">
                            <p>{{ $s->tlg_sewa->translatedFormat('d M') }} – {{ $s->tgl_kembali->translatedFormat('d M Y') }}
                                <span class="text-muted">· {{ $s->durasi_hari ?? 1 }} hari</span></p>
                            <p class="text-muted">
                                @if ($s->tgl_pengembalian)
                                    Kembali {{ $s->tgl_pengembalian->translatedFormat('d M') }}, {{ substr((string) $s->jam_pengembalian, 0, 5) }}
                                @elseif ($s->isDipesan())
                                    Belum diambil
                                @elseif ($s->isBatal())
                                    Dibatalkan
                                @else
                                    Belum dikembalikan
                                @endif
                            </p>
                        </td>
                        <td class="whitespace-nowrap text-right tabular-nums max-md:order-6 max-md:text-left md:max-[90rem]:hidden" data-label="Sewa">{{ $rp($s->biayaSewa()) }}</td>
                        <td class="whitespace-nowrap text-right tabular-nums max-md:order-7 md:max-[90rem]:hidden {{ $s->denda > 0 ? 'text-danger' : 'text-muted' }}" data-label="Denda">{{ $s->denda > 0 ? $rp($s->denda) : '—' }}
                            @if ($s->biaya_kerusakan > 0)<p class="text-xs text-danger" title="{{ $s->catatan_kembali }}">+ kerusakan {{ $rp($s->biaya_kerusakan) }}</p>@endif
                        </td>
                        <td class="whitespace-nowrap text-right tabular-nums max-md:order-2">
                            <p class="font-semibold {{ $s->isBatal() ? 'text-neutral-400 line-through' : '' }}">{{ $rp($s->total()) }}</p>
                            @if ($s->denda + $s->biaya_kerusakan > 0)
                                <p class="hidden text-xs text-danger md:max-[90rem]:block">+ denda {{ $rp($s->denda + $s->biaya_kerusakan) }}</p>
                            @endif
                            @if ($s->dp > 0 && $s->isBatal())
                                <p class="text-xs text-warn">sudah dibayar {{ $rp($s->dp) }}</p>
                            @elseif ($s->dp > 0 && ! $s->isSelesai())
                                <p class="text-xs text-muted">{{ $s->lunasDiMuka() ? 'lunas di muka' : 'DP '.$rp($s->dp) }}</p>
                            @elseif ($s->dp > 0)
                                <p class="text-xs text-muted">dibayar di muka {{ $rp($s->dp) }}</p>
                            @endif
                        </td>
                        <td class="max-md:order-4 max-md:text-right">
                            @include('partials.status-sewa')
                        </td>
                        <td class="cell-actions print:hidden max-md:order-8">
                            <div class="flex justify-end gap-1">
                                @if ($s->isSelesai())
                                    <a href="{{ route('laporan.pdf', $s) }}" target="_blank" class="btn btn-ghost btn-icon btn-sm" title="Nota PDF" aria-label="Nota PDF"><i data-lucide="download"></i></a>
                                    <a href="{{ route('kondisi.show', $s) }}" class="btn btn-ghost btn-icon btn-sm" title="Foto kondisi" aria-label="Foto kondisi"><i data-lucide="camera"></i></a>
                                    @if ($wa = \App\Support\WhatsApp::link($s))
                                        <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-ghost btn-icon btn-sm" title="Kirim nota via WhatsApp" aria-label="Kirim nota via WhatsApp"><i data-lucide="message-circle"></i></a>
                                    @endif
                                @elseif ($s->isBerjalan())
                                    <a href="{{ route('pengembalian.create', $s) }}" class="btn btn-ghost btn-icon btn-sm" title="Kembalikan" aria-label="Kembalikan"><i data-lucide="undo-2"></i></a>
                                @elseif ($s->isDipesan())
                                    <a href="{{ route('sewa.edit', $s) }}" class="btn btn-ghost btn-icon btn-sm" title="Ubah booking" aria-label="Ubah booking"><i data-lucide="pencil"></i></a>
                                @endif
                                @if (auth()->user()->isAdmin())
                                <form method="POST" action="{{ route('sewa.destroy', $s) }}" data-danger data-confirm-title="Hapus transaksi {{ $s->id_sewa }}?"
                                      data-confirm="Transaksi akan dihapus permanen dari laporan.">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-ghost btn-icon btn-sm hover:!text-danger" title="Hapus" aria-label="Hapus"><i data-lucide="trash-2"></i></button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9"><div class="empty"><i data-lucide="file-text"></i>Tidak ada transaksi pada filter ini.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="print:hidden">{{ $sewas->links() }}</div>
    </div>
@endsection
