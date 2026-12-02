@extends('layouts.app')

@section('title', 'Sewa')
@section('heading', 'Sewa')
@section('subheading', 'Mobil yang sedang dibawa customer dan booking yang akan datang.')

@section('actions')
    <a href="{{ route('kalender') }}" class="btn btn-secondary"><i data-lucide="calendar-days"></i> Kalender</a>
    <a href="{{ route('sewa.create') }}" class="btn btn-primary"><i data-lucide="plus"></i> Sewa / booking baru</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header flex-col items-stretch sm:flex-row sm:items-center">
            <div class="inline-flex self-start rounded-xl border border-line bg-paper p-1 text-sm">
                @foreach (['berjalan' => 'Berjalan', 'booking' => 'Booking', 'terlambat' => 'Terlambat'] as $val => $label)
                    <a href="{{ route('sewa.index', array_filter(['tab' => $val === 'berjalan' ? null : $val, 'search' => $search])) }}"
                       class="flex items-center gap-1.5 rounded-lg px-3.5 py-1.5 font-medium transition {{ $tab === $val ? 'bg-ink text-white' : 'text-muted hover:text-ink' }}">
                        {{ $label }}
                        @if ($jumlah[$val])
                            <span class="rounded-md px-1.5 text-[11px] tabular-nums {{ $tab === $val ? 'bg-white/20' : ($val === 'terlambat' ? 'bg-red-50 text-danger' : 'bg-neutral-100') }}">{{ $jumlah[$val] }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
            <form method="GET" class="input-group sm:w-80">
                <i data-lucide="search"></i>
                <input type="hidden" name="tab" value="{{ $tab === 'berjalan' ? '' : $tab }}">
                <input type="search" name="search" value="{{ $search }}" class="input" placeholder="Cari ID, customer, mobil, plat…">
            </form>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr><th>Sewa</th><th>Mobil</th><th>Customer</th><th>Periode</th><th class="text-right">Biaya</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody>
                @forelse ($sewas as $s)
                    <tr>
                        <td>
                            <p class="font-mono text-xs font-medium">{{ $s->id_sewa }}</p>
                            <div class="mt-1">
                                @if ($s->isDipesan())
                                    @if ($s->belumDiambil())
                                        <span class="badge badge-danger">Lewat {{ $s->mulai()->diffForHumans(null, true) }}, belum diambil</span>
                                    @else
                                        <span class="badge badge-light border-dashed">Diambil {{ $s->mulai()->diffForHumans() }}</span>
                                    @endif
                                @elseif ($s->terlambat())
                                    <span class="badge badge-danger">Terlambat {{ $s->batasKembali()->diffForHumans(null, true) }}</span>
                                @else
                                    <span class="badge badge-light">Kembali {{ $s->batasKembali()->diffForHumans() }}</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            <div class="flex items-center gap-3">
                                <img src="{{ $s->mobil?->gambarUrl() }}" alt="" class="size-10 rounded-lg border border-line bg-neutral-100 object-cover">
                                <div>
                                    <p class="font-medium">{{ $s->mobil?->merk ?? '—' }}</p>
                                    <p class="font-mono text-xs text-muted">{{ $s->mobil?->no_plat }}</p>
                                </div>
                            </div>
                        </td>
                        <td>
                            <p>{{ $s->customer->nama_customer ?? '—' }}</p>
                            <p class="text-xs tabular-nums text-muted">{{ $s->customer->no_telpon ?? '' }}</p>
                            @if ($e = $s->pengingat->first())
                                <p class="mt-1 inline-flex items-center gap-1 text-[11px] {{ $e->status === 'gagal' ? 'text-danger' : 'text-muted' }}"
                                   title="{{ $e->status === 'gagal' ? $e->error : $e->email }}">
                                    <i data-lucide="{{ $e->status === 'gagal' ? 'mail-x' : 'mail-check' }}" class="size-3.5"></i>
                                    {{ $e->label() }} · {{ $e->created_at?->diffForHumans() }}
                                </p>
                            @elseif (! $s->customer?->email)
                                <p class="mt-1 inline-flex items-center gap-1 text-[11px] text-neutral-400"><i data-lucide="mail-x" class="size-3.5"></i>Tanpa email</p>
                            @endif
                        </td>
                        <td class="whitespace-nowrap text-xs">
                            <p class="{{ $s->belumDiambil() ? 'font-medium text-danger' : '' }}">{{ $s->mulai()->translatedFormat('D, d M Y · H:i') }}</p>
                            <p class="{{ $s->terlambat() ? 'font-medium text-danger' : 'text-muted' }}">→ {{ $s->batasKembali()->translatedFormat('D, d M Y · H:i') }}</p>
                        </td>
                        <td class="whitespace-nowrap text-right">
                            <p class="font-medium tabular-nums">Rp {{ number_format($s->biayaSewa(), 0, ',', '.') }}</p>
                            <p class="text-xs text-muted">{{ $s->durasi_hari ?? 1 }} hari × {{ number_format($s->harga, 0, ',', '.') }}</p>
                            @if ($s->diskon > 0)<p class="text-xs text-muted" title="{{ $s->ket_diskon }}">diskon −{{ number_format($s->diskon, 0, ',', '.') }}</p>@endif
                        </td>
                        <td>
                            <div class="flex items-center justify-end gap-1">
                                @if ($s->isDipesan())
                                    <form method="POST" action="{{ route('sewa.serahkan', $s) }}" data-confirm-title="Serahkan {{ $s->mobil?->merk }}?"
                                          data-confirm="Mobil diserahkan ke {{ $s->customer->nama_customer ?? 'customer' }} dan status sewa menjadi berjalan." data-confirm-text="Serahkan">
                                        @csrf
                                        <button class="btn btn-primary btn-sm" data-loading="..."><i data-lucide="key-round"></i> Serahkan</button>
                                    </form>
                                @else
                                    <a href="{{ route('pengembalian.create', $s) }}" class="btn btn-primary btn-sm"><i data-lucide="undo-2"></i> Kembalikan</a>
                                @endif
                                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                                    <button type="button" @click="open = !open" class="btn btn-ghost btn-icon btn-sm" aria-label="Aksi lain"><i data-lucide="ellipsis"></i></button>
                                    <div x-cloak x-show="open" x-transition.origin.top.right
                                         class="absolute right-0 z-10 mt-1 w-48 rounded-xl border border-line bg-paper p-1 text-left shadow-pop">
                                        @if ($s->isBerjalan())
                                            <a href="{{ route('sewa.edit', $s) }}#perpanjang" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-neutral-100">
                                                <i data-lucide="calendar-clock" class="size-4 text-muted"></i> Perpanjang sewa
                                            </a>
                                        @endif
                                        <a href="{{ route('kondisi.show', $s) }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-neutral-100">
                                            <i data-lucide="camera" class="size-4 text-muted"></i> Foto kondisi
                                        </a>
                                        <a href="{{ route('sewa.edit', $s) }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-neutral-100">
                                            <i data-lucide="pencil" class="size-4 text-muted"></i> Ubah
                                        </a>
                                        @if ($s->customer?->email)
                                            <form method="POST" action="{{ route('sewa.email', $s) }}">
                                                @csrf
                                                <button class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-neutral-100">
                                                    <i data-lucide="send" class="size-4 text-muted"></i>
                                                    {{ $s->isDipesan() ? 'Kirim pengingat ambil' : ($s->terlambat() ? 'Kirim email terlambat' : 'Kirim pengingat kembali') }}
                                                </button>
                                            </form>
                                        @endif
                                        @if ($wa = \App\Support\WhatsApp::link($s))
                                            <a href="{{ $wa }}" target="_blank" rel="noopener" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-neutral-100">
                                                <i data-lucide="message-circle" class="size-4 text-muted"></i> {{ \App\Support\WhatsApp::label($s) }}
                                            </a>
                                        @endif
                                        <form method="POST" action="{{ route('sewa.batal', $s) }}" data-danger data-confirm-title="Batalkan {{ $s->id_sewa }}?"
                                              data-confirm="{{ $s->isDipesan() ? 'Booking dibatalkan dan jadwal mobil kembali kosong.' : 'Sewa dibatalkan dan mobil kembali tersedia.' }} Transaksi tetap tercatat di Laporan sebagai Batal."
                                              data-confirm-text="Batalkan">
                                            @csrf
                                            <button class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-danger hover:bg-red-50">
                                                <i data-lucide="x" class="size-4"></i> Batalkan
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">
                        <div class="empty">
                            <i data-lucide="{{ $tab === 'booking' ? 'calendar-days' : 'key-round' }}"></i>
                            {{ ['berjalan' => 'Tidak ada mobil yang sedang disewa.', 'booking' => 'Belum ada booking.', 'terlambat' => 'Tidak ada sewa yang terlambat.'][$tab] }}
                        </div>
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $sewas->links() }}
    </div>
@endsection
