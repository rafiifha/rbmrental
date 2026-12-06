@extends('layouts.app')

@php
    $edit = $sewa->exists;
    $tgl = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d') : '';
    $jam = fn ($v) => $v ? substr((string) $v, 0, 5) : '';
    $mobilJs = $mobils->map(fn ($m) => [
        'id' => $m->id_mobil, 'merk' => $m->merk, 'plat' => $m->no_plat, 'harga' => $m->harga,
        'tahun' => $m->tahun, 'warna' => $m->warna, 'img' => $m->gambarUrl(),
        'servis' => \App\Support\Servis::label($servis[$m->id_mobil]['level'] ?? 'ok'),
    ])->values();
    $customerJs = $customers->map(fn ($c) => [
        'id' => $c->id_customer, 'nama' => $c->nama_customer, 'telp' => $c->no_telpon,
        // Customer sewa yang sedang diubah tetap boleh, walau sudah di-blacklist setelahnya.
        'blacklist' => $c->blacklist && (int) $c->id_customer !== (int) $sewa->id_customer ? ($c->alasan_blacklist ?: 'tanpa keterangan') : null,
        'profil' => $profil[$c->id_customer] ?? \App\Support\ProfilCustomer::baru(),
        'terakhir' => $terakhir[$c->id_customer] ?? null,
    ])->values();
    $aturanDiskon = [
        'durasi' => \App\Support\Diskon::tingkatDurasi(),
        'langganan' => (float) config('rental.diskon_langganan_persen'),
        'maks' => (float) config('rental.diskon_maks_persen'),
    ];
    $judul = $edit ? ($sewa->isDipesan() ? 'Ubah booking ' : 'Ubah sewa ').$sewa->id_sewa : 'Sewa / booking baru';
@endphp

@section('title', $edit ? 'Ubah sewa' : 'Sewa baru')
@section('heading', $judul)
@section('subheading', $edit ? 'Perubahan mobil atau tanggal akan menghitung ulang biaya dan mengecek jadwal.' : 'Mobil yang bentrok dengan jadwal yang dipilih otomatis ditandai.')
@section('back', route('sewa.index', $edit && $sewa->isDipesan() ? ['tab' => 'booking'] : []))

@section('content')
    <form method="POST" action="{{ $edit ? route('sewa.update', $sewa) : route('sewa.store') }}"
          x-data="sewaForm({
              mobils: @js($mobilJs), customers: @js($customerJs),
              mobil: @js((int) old('id_mobil', $sewa->id_mobil) ?: null), customer: @js((int) old('id_customer', $sewa->id_customer) ?: null),
              tglSewa: @js(old('tlg_sewa', $tgl($sewa->tlg_sewa))), jamSewa: @js(old('jam_sewa', $jam($sewa->jam_sewa))),
              tglKembali: @js(old('tgl_kembali', $tgl($sewa->tgl_kembali))), jamKembali: @js(old('jam_kembali', $jam($sewa->jam_kembali))),
              mode: @js(old('mode')), edit: @js($edit), kecuali: @js($edit ? $sewa->id_sewa : null),
              perpanjang: @js($edit && $sewa->isBerjalan() ? [
                  'batas' => $sewa->batasKembali()->format('Y-m-d\TH:i:s'), 'biaya' => $sewa->biayaSewa(), 'harga' => (float) $sewa->harga, 'mobil' => (int) $sewa->id_mobil,
                  'toleransi' => (int) config('rental.toleransi_menit'),
                  'perJam' => (float) config('rental.denda_per_jam_persen') / 100, 'maksHari' => (float) config('rental.denda_maks_per_hari_persen') / 100,
              ] : null),
              batasLangsung: {{ (int) config('rental.serah_terima_menit') }},
              urlCek: @js(route('sewa.ketersediaan')), aturanDiskon: @js($aturanDiskon),
              sudahBayar: {{ (int) $sewa->dp }},
              bayarAwal: @js(old('bayar_awal', '')),
          })"
          @submit="if (!validasi()) $event.preventDefault()"
          class="grid gap-6 max-lg:pb-20 lg:grid-cols-3">
        @csrf
        @if ($edit) @method('PUT') @endif
        <input type="hidden" name="id_mobil" :value="mobil">
        <input type="hidden" name="id_customer" :value="customer">
        <input type="hidden" name="mode" :value="modeEfektif">

        <div class="space-y-6 lg:col-span-2">
            {{-- 1. Periode --}}
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title flex items-center gap-2.5"><span class="grid size-6 place-items-center rounded-full bg-brand text-xs text-white">1</span> Periode sewa</h2>
                    <div class="flex gap-1">
                        @foreach ([1, 2, 3, 7] as $d)
                            <button type="button" @click="setDurasi({{ $d }})" class="btn btn-secondary btn-sm"
                                    :class="durasi === {{ $d }} && validRange && '!bg-brand !text-white !border-brand'">{{ $d }}h</button>
                        @endforeach
                    </div>
                </div>
                <div class="space-y-5 p-5">
                    @unless ($edit)
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (['langsung' => ['key-round', 'Serahkan sekarang', 'Mobil langsung dibawa customer'], 'booking' => ['calendar-days', 'Booking', 'Pesan untuk jadwal mendatang']] as $val => [$icon, $label, $desc])
                                <button type="button" @click="setMode('{{ $val }}')"
                                        class="flex items-start gap-3 rounded-xl border p-3 text-left transition"
                                        :class="modeEfektif === '{{ $val }}' ? 'border-brand ring-1 ring-brand bg-brand-soft' : 'border-line hover:border-neutral-400'">
                                    <i data-lucide="{{ $icon }}" class="mt-0.5 size-4 shrink-0"></i>
                                    <span><span class="block text-sm font-medium">{{ $label }}</span><span class="block text-xs text-muted">{{ $desc }}</span></span>
                                </button>
                            @endforeach
                        </div>
                    @endunless
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <span class="label" x-text="modeEfektif === 'booking' ? 'Diambil' : 'Mulai'"></span>
                            <div class="flex gap-2">
                                <input type="date" name="tlg_sewa" x-model="tglSewa" required class="input @error('tlg_sewa') input-invalid @enderror">
                                <input type="time" name="jam_sewa" x-model="jamSewa" required class="input w-32 @error('jam_sewa') input-invalid @enderror">
                            </div>
                            @error('tlg_sewa')<p class="error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <span class="label">Kembali</span>
                            <div class="flex gap-2">
                                <input type="date" name="tgl_kembali" x-model="tglKembali" :min="tglSewa" required class="input @error('tgl_kembali') input-invalid @enderror">
                                <input type="time" name="jam_kembali" x-model="jamKembali" required class="input w-32 @error('jam_kembali') input-invalid @enderror">
                            </div>
                            @error('tgl_kembali')<p class="error">{{ $message }}</p>@enderror
                            @error('jam_kembali')<p class="error">{{ $message }}</p>@enderror
                            <p class="error" x-show="!validRange && tglKembali" x-cloak>Waktu kembali harus setelah waktu mulai.</p>
                        </div>
                    </div>
                    <p class="hint !mt-2" x-show="!edit && modeHint" x-cloak x-text="modeHint"></p>

                    {{-- Perpanjang vs denda (sewa berjalan) --}}
                    @if ($edit && $sewa->isBerjalan())
                    <template x-if="perpanjang">
                        <div id="perpanjang" class="rounded-xl border border-line bg-neutral-50 p-4 text-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-medium">Perpanjang sewa</p>
                                <div class="flex gap-1">
                                    <template x-for="h in [1, 2, 3]" :key="h">
                                        <button type="button" @click="perpanjangHari(h)" class="btn btn-secondary btn-sm" x-text="'+' + h + ' hari'"></button>
                                    </template>
                                </div>
                            </div>
                            <p class="mt-1 text-xs text-muted">Batas kembali sekarang: <span x-text="tglLabel(perpanjang.batas)"></span>. Ubah tanggal/jam kembali di atas untuk membandingkan.</p>

                            <template x-if="banding">
                                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                                    <div class="rounded-lg border bg-paper p-3" :class="banding.hemat === 'perpanjang' ? 'border-brand ring-1 ring-brand' : 'border-line'">
                                        <p class="text-xs text-muted">Diperpanjang sampai waktu ini</p>
                                        <p class="mt-0.5 text-lg font-semibold tabular-nums" x-text="'+ ' + rupiah(banding.tambahan)"></p>
                                        <p class="text-xs text-muted">tambahan biaya sewa<span x-show="banding.ketDiskon" x-text="' (diskon ' + banding.ketDiskon + ')'"></span></p>
                                    </div>
                                    <div class="rounded-lg border bg-paper p-3" :class="banding.hemat === 'denda' ? 'border-brand ring-1 ring-brand' : 'border-line'">
                                        <p class="text-xs text-muted">Tidak diperpanjang, kembali di waktu ini</p>
                                        <p class="mt-0.5 text-lg font-semibold tabular-nums text-danger" x-text="'+ ' + rupiah(banding.denda)"></p>
                                        <p class="text-xs text-muted" x-text="'denda keterlambatan ' + banding.telat"></p>
                                    </div>
                                    <p class="text-xs sm:col-span-2" :class="banding.hemat === 'sama' ? 'text-muted' : 'text-ink'" x-text="banding.saran"></p>
                                </div>
                            </template>
                        </div>
                    </template>
                    @endif
                </div>
            </section>

            {{-- 2. Mobil --}}
            <section class="card">
                <div class="card-header flex-wrap gap-y-3">
                    <h2 class="card-title flex items-center gap-2.5 whitespace-nowrap">
                        <span class="grid size-6 place-items-center rounded-full bg-brand text-xs text-white">2</span> Pilih mobil
                        <span class="text-xs font-normal text-muted" x-show="validRange" x-text="tersediaCount + ' dari ' + mobils.length + ' tersedia'"></span>
                        <span x-show="memuat" x-cloak><i data-lucide="loader-circle" class="size-4 animate-spin text-muted"></i></span>
                    </h2>
                    <div class="input-group w-full sm:w-56">
                        <i data-lucide="search"></i>
                        <input type="search" x-model="qMobil" class="input h-9" placeholder="Cari mobil…">
                    </div>
                </div>
                <div class="grid max-h-[26rem] gap-3 overflow-y-auto p-5 sm:grid-cols-2">
                    <template x-for="m in filteredMobils" :key="m.id">
                        <button type="button" @click="pilihMobil(m)"
                                class="flex items-center gap-3 rounded-xl border p-2.5 text-left transition"
                                :class="{
                                    'border-brand ring-1 ring-brand bg-brand-soft': mobil === m.id,
                                    'border-line hover:border-neutral-400': mobil !== m.id && !bentrokMobil[m.id],
                                    'border-line bg-neutral-50 opacity-60 hover:opacity-90': mobil !== m.id && bentrokMobil[m.id],
                                }">
                            <img :src="m.img" alt="" class="h-14 w-20 shrink-0 rounded-lg bg-neutral-100 object-cover" :class="bentrokMobil[m.id] && 'grayscale'">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-medium" x-text="m.merk"></span>
                                <span class="block font-mono text-xs text-muted" x-text="m.plat + ' · ' + m.tahun"></span>
                                <span x-show="!bentrokMobil[m.id]" class="mt-0.5 block text-sm font-semibold tabular-nums" x-text="rupiah(m.harga) + '/hari'"></span>
                                <span x-show="bentrokMobil[m.id]" class="mt-0.5 block text-[11px] leading-4 text-danger" x-text="bentrokMobil[m.id]"></span>
                                <span x-show="m.servis && !bentrokMobil[m.id]" class="mt-0.5 inline-flex items-center gap-1 text-[11px] leading-4 text-danger"><i data-lucide="wrench" class="size-3"></i><span x-text="m.servis"></span></span>
                                <span x-show="bentrokMobil[m.id] && kosong[m.id]" class="block text-[11px] leading-4 text-neutral-700" x-text="'Kosong mulai ' + tglLabel(kosong[m.id])"></span>
                            </span>
                            <span class="grid size-5 shrink-0 place-items-center rounded-full border transition"
                                  :class="mobil === m.id ? 'border-brand bg-brand text-white' : 'border-line'">
                                <svg x-show="mobil === m.id" class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg>
                            </span>
                        </button>
                    </template>
                    <p x-show="!filteredMobils.length" class="col-span-full py-8 text-center text-sm text-muted">Tidak ada mobil yang cocok.</p>
                </div>
                {{-- Saran saat mobil terpilih bentrok --}}
                <div x-show="mobil && bentrokMobil[mobil]" x-cloak class="mx-5 mb-5 rounded-xl border border-red-200 bg-red-50/60 p-4">
                    <p class="text-sm font-medium text-danger" x-text="(selectedMobil?.merk ?? 'Mobil') + ' tidak tersedia di jadwal ini'"></p>
                    <p class="mt-0.5 text-xs text-danger/80" x-text="bentrokMobil[mobil]"></p>

                    <div class="mt-3 flex flex-wrap items-center gap-2" x-show="kosong[mobil]">
                        <span class="text-sm">Kosong lagi mulai <strong x-text="tglLabel(kosong[mobil])"></strong></span>
                        <button type="button" @click="geser(kosong[mobil])" class="btn btn-secondary btn-sm">
                            <i data-lucide="calendar-clock"></i> Geser jadwal ke situ
                        </button>
                    </div>
                    <p class="mt-3 text-xs text-muted" x-show="!kosong[mobil]">Belum bisa diperkirakan kapan mobil ini kosong (ditahan atau belum dikembalikan).</p>

                    <template x-if="alternatif.length">
                        <div class="mt-4 border-t border-red-200/70 pt-3">
                            <p class="mb-2 text-xs font-medium uppercase tracking-wider text-muted">Atau pilih mobil serupa yang kosong</p>
                            <div class="flex flex-wrap gap-2">
                                <template x-for="a in alternatif" :key="a.id">
                                    <button type="button" @click="mobil = a.id" class="flex items-center gap-2 rounded-lg border border-line bg-paper py-1.5 pl-1.5 pr-3 text-left text-xs transition hover:border-brand">
                                        <img :src="a.img" alt="" class="h-8 w-11 rounded-md bg-neutral-100 object-cover">
                                        <span>
                                            <span class="block font-medium" x-text="a.merk + ' · ' + a.plat"></span>
                                            <span class="block tabular-nums text-muted" x-text="rupiah(a.harga) + '/hari' + selisihHarga(a)"></span>
                                        </span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
                <p x-show="selectedMobil?.servis && !bentrokMobil[mobil]" x-cloak class="mx-5 mb-5 flex items-center gap-2 rounded-xl border border-red-200 bg-red-50/60 px-4 py-2.5 text-sm text-danger">
                    <i data-lucide="wrench" class="size-4 shrink-0"></i>
                    <span><span x-text="selectedMobil?.merk + ': ' + selectedMobil?.servis?.toLowerCase()"></span>. Pertimbangkan mobil lain atau jadwalkan servis setelah sewa ini.</span>
                </p>
                @error('id_mobil')<p class="error px-5 pb-4">{{ $message }}</p>@enderror
            </section>

            {{-- 3. Customer --}}
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title flex items-center gap-2.5"><span class="grid size-6 place-items-center rounded-full bg-brand text-xs text-white">3</span> Pilih customer</h2>
                    <a href="{{ route('customer.create') }}" class="btn btn-ghost btn-sm"><i data-lucide="plus"></i> Customer baru</a>
                </div>
                <div class="p-5" x-data="{ open: false }" @click.outside="open = false">
                    <div class="relative">
                        <div class="input-group">
                            <i data-lucide="user"></i>
                            <input type="text" class="input" :placeholder="selectedCustomer ? '' : 'Ketik nama atau no. telepon…'"
                                   x-model="qCustomer" @focus="open = true" @input="open = true" @keydown.escape="open = false"
                                   :class="selectedCustomer && !open && 'text-transparent'">
                            <div x-show="selectedCustomer && !open" @click="open = true; $el.previousElementSibling.focus()"
                                 class="absolute inset-y-0 left-10 right-3 flex cursor-text items-center gap-2 text-sm">
                                <span class="font-medium" x-text="selectedCustomer?.nama"></span>
                                <span class="text-muted" x-text="selectedCustomer?.telp"></span>
                                <span class="badge !py-0 !text-[10px]" :class="badgeProfil(selectedCustomer?.profil)" x-text="selectedCustomer?.profil.label"></span>
                            </div>
                        </div>
                        <div x-cloak x-show="open" x-transition.origin.top
                             class="absolute z-20 mt-1.5 max-h-64 w-full overflow-y-auto rounded-xl border border-line bg-paper p-1 shadow-pop">
                            <template x-for="c in filteredCustomers" :key="c.id">
                                <button type="button" @click="if (!blokirCustomer(c)) { customer = c.id; qCustomer = ''; open = false }"
                                        class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left text-sm"
                                        :class="blokirCustomer(c) ? 'cursor-not-allowed opacity-60' : (customer === c.id ? 'bg-neutral-100' : 'hover:bg-neutral-100')">
                                    <span class="min-w-0">
                                        <span class="font-medium" :class="c.blacklist && 'line-through'" x-text="c.nama"></span> <span class="text-xs text-muted" x-text="'#' + c.id"></span>
                                        <span x-show="c.blacklist" class="badge badge-danger ml-1 !py-0 !text-[10px]">Blacklist</span>
                                        <span x-show="!c.blacklist" class="badge ml-1 !py-0 !text-[10px]" :class="badgeProfil(c.profil)" x-text="c.profil.label"></span>
                                        <span x-show="blokirCustomer(c)" class="block truncate text-[11px] text-danger" x-text="blokirCustomer(c)"></span>
                                    </span>
                                    <span class="shrink-0 text-xs tabular-nums text-muted" x-text="c.telp"></span>
                                </button>
                            </template>
                            <p x-show="!filteredCustomers.length" class="px-3 py-6 text-center text-sm text-muted">Tidak ditemukan.</p>
                        </div>
                    </div>
                    <template x-if="selectedCustomer">
                        <div class="mt-3 rounded-xl border p-3 text-sm"
                             :class="selectedCustomer.profil.nada === 'bahaya' ? 'border-red-200 bg-red-50/60' : 'border-line bg-neutral-50'">
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                                <span class="badge" :class="badgeProfil(selectedCustomer.profil)" x-text="selectedCustomer.profil.label"></span>
                                <span><strong class="tabular-nums" x-text="selectedCustomer.profil.selesai"></strong> <span class="text-muted">sewa selesai</span></span>
                                <span><strong class="tabular-nums" x-text="selectedCustomer.profil.telat"></strong> <span class="text-muted">kali telat</span></span>
                                <span><strong class="tabular-nums" x-text="selectedCustomer.profil.batal"></strong> <span class="text-muted">batal</span></span>
                                <span x-show="selectedCustomer.profil.denda > 0"><span class="text-muted">total denda</span> <strong class="tabular-nums" x-text="rupiah(selectedCustomer.profil.denda)"></strong></span>
                            </div>
                            <p x-show="selectedCustomer.profil.catatan" class="mt-1.5 text-xs"
                               :class="selectedCustomer.profil.nada === 'bahaya' ? 'text-danger' : 'text-muted'" x-text="selectedCustomer.profil.catatan"></p>
                            <div x-show="!edit && saranTerakhir" class="mt-2.5 flex flex-wrap items-center gap-2 border-t border-line pt-2.5 text-xs">
                                <span class="text-muted">Sewa terakhir:</span>
                                <span class="font-medium" x-text="saranTerakhir?.label"></span>
                                <button type="button" @click="pakaiTerakhir()" class="btn btn-ghost btn-sm !h-7">Pakai lagi</button>
                            </div>
                        </div>
                    </template>
                    <p class="error" x-show="customer && bentrokCustomer[customer]" x-cloak x-text="'Customer bentrok: ' + bentrokCustomer[customer]"></p>
                    @error('id_customer')<p class="error">{{ $message }}</p>@enderror
                </div>
            </section>
        </div>

        {{-- Ringkasan --}}
        <aside class="lg:sticky lg:top-24 lg:self-start">
            <div class="card overflow-hidden">
                <div class="relative aspect-[16/9] bg-neutral-100" :class="!selectedMobil && 'max-lg:hidden'">
                    <template x-if="selectedMobil?.img"><img :src="selectedMobil.img" alt="" class="size-full object-cover"></template>
                    <div x-show="!selectedMobil?.img" class="grid size-full place-items-center bg-gradient-to-br from-neutral-100 to-brand-soft text-brand/30"><i data-lucide="car-front" class="size-12" stroke-width="1.25"></i></div>
                    <span x-show="!edit" class="badge absolute left-3 top-3" :class="modeEfektif === 'booking' ? 'badge-warn' : 'badge-info'"
                          x-text="modeEfektif === 'booking' ? 'Booking' : 'Serahkan sekarang'"></span>
                </div>
                <div class="p-5">
                    <p class="text-xs font-medium uppercase tracking-wider text-muted">Ringkasan</p>
                    <p class="mt-1 text-lg font-semibold tracking-tight" x-text="selectedMobil ? selectedMobil.merk : 'Belum memilih mobil'"></p>
                    <p class="text-sm text-muted" x-text="selectedCustomer ? 'untuk ' + selectedCustomer.nama : 'Customer belum dipilih'"></p>

                    <dl class="mt-5 space-y-2.5 border-t border-line pt-4 text-sm">
                        <div class="flex justify-between"><dt class="text-muted">Harga / hari</dt><dd class="tabular-nums" x-text="selectedMobil ? rupiah(selectedMobil.harga) : '—'"></dd></div>
                        <div class="flex justify-between"><dt class="text-muted">Durasi</dt><dd x-text="validRange ? durasi + ' hari' : '—'"></dd></div>
                    </dl>
                    <div x-show="diskon.nominal > 0" x-cloak class="mt-2.5 flex justify-between gap-3 text-sm">
                        <span class="text-muted">Diskon <span class="text-xs" x-text="'(' + diskon.ket + ')'"></span></span>
                        <span class="shrink-0 tabular-nums" x-text="'− ' + rupiah(diskon.nominal)"></span>
                    </div>
                    <div class="mt-4 flex items-end justify-between border-t border-line pt-4">
                        <span class="text-sm font-medium">Total sewa</span>
                        <span class="text-right">
                            <span x-show="diskon.nominal > 0" x-cloak class="block text-xs text-muted line-through tabular-nums" x-text="rupiah(bruto)"></span>
                            <span class="text-2xl font-semibold tracking-tight tabular-nums" x-text="selectedMobil && validRange ? rupiah(bruto - diskon.nominal) : '—'"></span>
                        </span>
                    </div>
                    <p x-show="saranDiskon" x-cloak class="mt-2 rounded-lg bg-neutral-100 px-3 py-2 text-xs text-neutral-700" x-text="saranDiskon"></p>

                    {{-- Pembayaran: biaya sewa dibayar lunas di awal --}}
                    <div class="mt-4 border-t border-line pt-4" x-show="selectedMobil && validRange" x-cloak>
                        <div x-show="sudahBayar > 0" class="mb-3 flex justify-between text-sm">
                            <span class="text-muted">Sudah dibayar</span>
                            <span class="tabular-nums text-brand" x-text="rupiah(sudahBayar)"></span>
                        </div>

                        <template x-if="harusBayar > 0">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <label class="label !mb-0" for="bayar_awal" x-text="sudahBayar > 0 ? 'Tambahan dibayar' : 'Uang diterima'"></label>
                                    <span class="text-xs text-muted">harus <strong class="tabular-nums text-ink" x-text="rupiah(harusBayar)"></strong></span>
                                </div>
                                <div class="relative mt-1.5">
                                    <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-muted">Rp</span>
                                    <input id="bayar_awal" name="bayar_awal" type="number" min="0" step="1000" x-model="bayarAwal" x-ref="bayarAwal" :placeholder="harusBayar"
                                           class="input h-11 pl-10 tabular-nums @error('bayar_awal') input-invalid @enderror" :class="kurangBayar && bayarAwal !== '' && 'input-invalid'">
                                </div>
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    <button type="button" class="btn btn-secondary btn-sm" @click="bayarAwal = harusBayar">Uang pas</button>
                                    <template x-for="n in pecahan" :key="n">
                                        <button type="button" class="btn btn-secondary btn-sm tabular-nums" @click="bayarAwal = n" x-text="rupiah(n)"></button>
                                    </template>
                                </div>
                                @error('bayar_awal')<p class="error">{{ $message }}</p>@enderror
                                <div x-show="bayarAwal !== ''" class="mt-3 flex justify-between rounded-xl bg-neutral-50 px-3.5 py-2.5 text-sm">
                                    <span class="text-muted">Kembalian</span>
                                    <span class="font-semibold tabular-nums" :class="kurangBayar && 'text-danger'"
                                          x-text="kurangBayar ? 'Kurang ' + rupiah(harusBayar - Number(bayarAwal)) : rupiah(Number(bayarAwal) - harusBayar)"></span>
                                </div>
                            </div>
                        </template>

                        <p x-show="harusBayar === 0 && kelebihan === 0" class="flex items-center gap-2 rounded-xl bg-brand-soft px-3.5 py-2.5 text-sm font-medium text-brand-dark">
                            <i data-lucide="circle-check" class="size-4"></i> Biaya sewa sudah lunas
                        </p>
                        <p x-show="kelebihan > 0" class="rounded-xl bg-warn-soft px-3.5 py-2.5 text-sm text-warn">
                            Biaya sewa turun. Kembalikan <strong class="tabular-nums" x-text="rupiah(kelebihan)"></strong> ke customer setelah disimpan.
                        </p>
                    </div>
                    <p class="mt-3 text-xs leading-5 text-muted">
                        Jeda antar sewa {{ config('rental.jeda_menit') }} menit. Toleransi telat {{ config('rental.toleransi_menit') }} menit, lalu denda
                        {{ config('rental.denda_per_jam_persen') + 0 }}%/jam (maks. 1× harga per hari).
                    </p>
                    <button class="btn btn-primary mt-5 h-11 w-full" data-loading="Menyimpan..."
                            :disabled="!validRange || (mobil && bentrokMobil[mobil]) || (customer && bentrokCustomer[customer])">
                        <i data-lucide="check"></i>
                        <span x-text="edit ? 'Simpan perubahan' : (modeEfektif === 'booking' ? 'Simpan booking' : 'Mulai sewa')"></span>
                    </button>
                </div>
            </div>
        </aside>

        {{-- Bar bawah (HP): total + simpan tanpa harus scroll ke ringkasan --}}
        <div class="fixed inset-x-0 bottom-0 z-30 flex items-center gap-3 border-t border-line bg-paper/95 px-4 py-3 backdrop-blur lg:hidden">
            <div class="min-w-0 flex-1">
                <p class="truncate text-xs text-muted" x-text="selectedMobil ? selectedMobil.merk + (validRange ? ' · ' + durasi + ' hari' : '') : 'Belum memilih mobil'"></p>
                <p class="font-semibold tabular-nums" x-text="totalSewa ? rupiah(totalSewa) : '—'"></p>
            </div>
            <button class="btn btn-primary h-11 shrink-0" data-loading="Menyimpan..."
                    :disabled="!validRange || (mobil && bentrokMobil[mobil]) || (customer && bentrokCustomer[customer])">
                <i data-lucide="check"></i>
                <span x-text="edit ? 'Simpan' : (modeEfektif === 'booking' ? 'Simpan booking' : 'Mulai sewa')"></span>
            </button>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        function sewaForm(init) {
            const pad = n => String(n).padStart(2, '0');
            return {
                ...init,
                qMobil: '',
                qCustomer: '',
                bentrokMobil: {},
                bentrokCustomer: {},
                kosong: {},
                memuat: false,
                timer: null,
                init() {
                    ['tglSewa', 'jamSewa', 'tglKembali', 'jamKembali'].forEach(f => this.$watch(f, () => this.cekNanti()));
                    this.cek();
                },
                get mulaiDate() { return new Date(`${this.tglSewa}T${this.jamSewa || '00:00'}`) },
                get selesaiDate() { return new Date(`${this.tglKembali}T${this.jamKembali || '00:00'}`) },
                get jamTotal() { return (this.selesaiDate - this.mulaiDate) / 36e5 },
                get validRange() { return this.jamTotal > 0 },
                get totalSewa() { return this.selectedMobil && this.validRange ? this.bruto - this.diskon.nominal : 0 },
                get harusBayar() { return Math.max(0, Math.round(this.totalSewa) - this.sudahBayar) },
                get kelebihan() { return this.totalSewa > 0 ? Math.max(0, this.sudahBayar - Math.round(this.totalSewa)) : 0 },
                get kurangBayar() { return this.harusBayar > 0 && (Number(this.bayarAwal) || 0) < this.harusBayar },
                /** Tombol cepat: pecahan uang tunai di atas tagihan. */
                get pecahan() {
                    const t = this.harusBayar;
                    return [...new Set([50000, 100000, 500000].map(k => Math.ceil(t / k) * k))].filter(n => n > t).slice(0, 2);
                },
                get durasi() { return Math.max(1, Math.ceil(Math.round(this.jamTotal * 60) / 1440)) },
                /** Mode otomatis: jadwal jauh di depan = booking, kecuali dipilih manual. */
                get modeEfektif() {
                    if (this.edit) return null;
                    if (this.mode) return this.mode;
                    return (this.mulaiDate - new Date()) / 60000 > this.batasLangsung ? 'booking' : 'langsung';
                },
                get modeHint() {
                    const menit = (this.mulaiDate - new Date()) / 60000;
                    if (this.modeEfektif === 'langsung' && menit > this.batasLangsung)
                        return 'Jadwal mulai masih jauh. Sewa langsung hanya untuk mobil yang diserahkan sekarang — pilih Booking.';
                    if (this.modeEfektif === 'booking' && menit <= 0)
                        return 'Booking harus untuk waktu mendatang. Untuk mobil yang dibawa sekarang pilih "Serahkan sekarang".';
                    return '';
                },
                setMode(m) {
                    this.mode = m;
                    if (m === 'langsung') {
                        const d = new Date(); d.setMinutes(Math.ceil(d.getMinutes() / 5) * 5, 0, 0);
                        const lama = this.validRange ? this.jamTotal : 24;
                        this.tglSewa = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
                        this.jamSewa = `${pad(d.getHours())}:${pad(d.getMinutes())}`;
                        const e = new Date(d.getTime() + lama * 36e5);
                        this.tglKembali = `${e.getFullYear()}-${pad(e.getMonth() + 1)}-${pad(e.getDate())}`;
                        this.jamKembali = `${pad(e.getHours())}:${pad(e.getMinutes())}`;
                    }
                },
                get selectedMobil() { return this.mobils.find(m => m.id === this.mobil) },
                get selectedCustomer() { return this.customers.find(c => c.id === this.customer) },
                blokirCustomer(c) { return c.blacklist ? 'Blacklist: ' + c.blacklist : this.bentrokCustomer[c.id] },
                get tersediaCount() { return this.mobils.filter(m => !this.bentrokMobil[m.id]).length },
                get filteredMobils() {
                    const q = this.qMobil.toLowerCase();
                    return this.mobils
                        .filter(m => (m.merk + ' ' + m.plat + ' ' + m.warna).toLowerCase().includes(q))
                        .sort((a, b) => (!!this.bentrokMobil[a.id]) - (!!this.bentrokMobil[b.id]));
                },
                get filteredCustomers() {
                    const q = this.qCustomer.toLowerCase();
                    return this.customers.filter(c => (c.nama + ' ' + (c.telp || '') + ' ' + c.id).toLowerCase().includes(q)).slice(0, 50);
                },
                /** Mobil bentrok tetap bisa dipilih agar saran jadwal & alternatifnya muncul; tombol simpan tetap terkunci. */
                pilihMobil(m) {
                    this.mobil = m.id;
                },
                /** Mobil kosong yang paling mirip dengan mobil terpilih: merk sama dulu, lalu selisih harga terkecil. */
                get alternatif() {
                    const p = this.selectedMobil;
                    if (!p || !this.bentrokMobil[p.id]) return [];
                    const kata = s => (s || '').toLowerCase().split(/\s+/)[0];
                    const skor = m => (kata(m.merk) === kata(p.merk) ? 0 : 1) * 1e12 + Math.abs(m.harga - p.harga);
                    return this.mobils
                        .filter(m => m.id !== p.id && !this.bentrokMobil[m.id])
                        .sort((a, b) => skor(a) - skor(b))
                        .slice(0, 3);
                },
                selisihHarga(a) {
                    const d = a.harga - (this.selectedMobil?.harga ?? a.harga);
                    return d === 0 ? ' · harga sama' : (d > 0 ? ' · +' : ' · −') + rupiah(Math.abs(d));
                },
                /** Geser jadwal ke waktu mulai baru dengan durasi tetap. */
                geser(mulaiStr) {
                    const lama = this.selesaiDate - this.mulaiDate;
                    const a = new Date(mulaiStr.replace(' ', 'T'));
                    const e = new Date(a.getTime() + lama);
                    const tgl = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
                    const jam = d => `${pad(d.getHours())}:${pad(d.getMinutes())}`;
                    this.tglSewa = tgl(a); this.jamSewa = jam(a);
                    this.tglKembali = tgl(e); this.jamKembali = jam(e);
                    this.mode = null; // mode langsung/booking ditentukan otomatis dari jadwal baru
                    toast.success('Jadwal digeser', 'Mulai ' + this.tglLabel(mulaiStr) + ', durasi tetap.');
                },
                tglLabel(s) {
                    if (!s) return '';
                    return new Date(s.replace(' ', 'T')).toLocaleString('id-ID', { weekday: 'short', day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });
                },
                /** Bandingkan biaya perpanjangan dengan denda bila customer kembali di waktu yang sama tanpa perpanjang. */
                get banding() {
                    const p = this.perpanjang;
                    if (!p || !this.validRange || this.mobil !== p.mobil) return null;
                    const menit = Math.round((this.selesaiDate - new Date(p.batas)) / 60000);
                    if (menit <= 0) return null;

                    const tambahan = Math.max(0, (this.bruto - this.diskon.nominal) - p.biaya);
                    let denda = 0, hari = 0, jam = 0;
                    if (menit > p.toleransi) {
                        hari = Math.floor(menit / 1440); jam = Math.ceil((menit - hari * 1440) / 60);
                        denda = hari * p.harga * p.maksHari + Math.min(jam * p.harga * p.perJam, p.harga * p.maksHari);
                    }
                    const telat = menit <= p.toleransi ? `${menit} menit (masih toleransi)` : (hari ? hari + ' hari ' : '') + (jam ? jam + ' jam' : '');
                    const selisih = Math.abs(denda - tambahan);
                    const hemat = selisih < 1 ? 'sama' : (tambahan < denda ? 'perpanjang' : 'denda');
                    const saran = {
                        perpanjang: `Perpanjang lebih hemat ${rupiah(selisih)} untuk customer, dan jadwal mobil langsung terkunci sampai waktu ini.`,
                        denda: `Membayar denda lebih murah ${rupiah(selisih)}, tapi jadwal mobil tidak dikunci: mobil bisa dipesan orang lain.`,
                        sama: 'Biayanya sama. Perpanjang tetap lebih aman karena jadwal mobil langsung terkunci.',
                    }[hemat];
                    return { tambahan, denda, telat, hemat, saran, ketDiskon: this.diskon.ket };
                },
                perpanjangHari(h) {
                    const b = new Date(this.perpanjang.batas);
                    b.setDate(b.getDate() + h);
                    this.tglKembali = `${b.getFullYear()}-${pad(b.getMonth() + 1)}-${pad(b.getDate())}`;
                    this.jamKembali = `${pad(b.getHours())}:${pad(b.getMinutes())}`;
                },
                get bruto() { return this.selectedMobil && this.validRange ? this.selectedMobil.harga * this.durasi : 0 },
                /** Sama dengan App\Support\Diskon::hitung (server tetap menghitung ulang saat simpan). */
                get diskon() {
                    const a = this.aturanDiskon, ket = [];
                    let persen = 0, durasiPersen = 0, minHari = 0;
                    for (const [hari, p] of Object.entries(a.durasi)) if (this.durasi >= +hari) { durasiPersen = p; minHari = hari; }
                    if (durasiPersen > 0) { persen += durasiPersen; ket.push(`${durasiPersen}% sewa ≥${minHari} hari`); }
                    if (a.langganan > 0 && this.selectedCustomer?.profil.label === 'Langganan') { persen += a.langganan; ket.push(`${a.langganan}% langganan`); }
                    persen = Math.min(persen, a.maks);
                    const nominal = Math.round(this.bruto * persen / 100);
                    return { persen, nominal, ket: ket.join(' + ') };
                },
                /** Petunjuk bila tambah 1-2 hari sudah dapat tingkat diskon berikutnya. */
                get saranDiskon() {
                    if (!this.bruto) return '';
                    const next = Object.entries(this.aturanDiskon.durasi).find(([hari]) => +hari > this.durasi);
                    if (!next || +next[0] - this.durasi > 2) return '';
                    return `Tambah ${+next[0] - this.durasi} hari lagi untuk diskon ${next[1]}% (sewa ≥${next[0]} hari).`;
                },
                get saranTerakhir() {
                    const t = this.selectedCustomer?.terakhir;
                    const m = t && this.mobils.find(x => x.id === t.mobil);
                    return m ? { ...t, label: `${m.merk} · ${m.plat} · ${t.durasi} hari` } : null;
                },
                pakaiTerakhir() {
                    const t = this.saranTerakhir;
                    if (!t) return;
                    this.mobil = t.mobil;
                    this.setDurasi(t.durasi);
                },
                badgeProfil(p) {
                    return { bahaya: 'badge-danger', baik: 'badge-ok' }[p?.nada] ?? 'badge-light';
                },
                setDurasi(hari) {
                    const a = this.mulaiDate;
                    if (isNaN(a)) return;
                    a.setDate(a.getDate() + hari);
                    this.tglKembali = `${a.getFullYear()}-${pad(a.getMonth() + 1)}-${pad(a.getDate())}`;
                    this.jamKembali = this.jamSewa;
                },
                cekNanti() {
                    clearTimeout(this.timer);
                    this.timer = setTimeout(() => this.cek(), 300);
                },
                async cek() {
                    if (!this.validRange) return;
                    this.memuat = true;
                    const u = new URL(this.urlCek);
                    u.searchParams.set('mulai', `${this.tglSewa} ${this.jamSewa}`);
                    u.searchParams.set('selesai', `${this.tglKembali} ${this.jamKembali}`);
                    if (this.kecuali) u.searchParams.set('kecuali', this.kecuali);
                    try {
                        const r = await fetch(u, { headers: { Accept: 'application/json' } });
                        if (r.ok) {
                            const data = await r.json();
                            this.bentrokMobil = data.mobil;
                            this.bentrokCustomer = data.customer;
                            this.kosong = data.kosong ?? {};
                        }
                    } finally {
                        this.memuat = false;
                    }
                },
                validasi() {
                    if (!this.mobil) { toast.warning('Lengkapi data sewa', 'Pilih mobil terlebih dahulu.'); return false; }
                    if (!this.customer) { toast.warning('Lengkapi data sewa', 'Pilih customer terlebih dahulu.'); return false; }
                    if (this.modeHint) { toast.warning('Periksa jadwal', this.modeHint); return false; }
                    if (this.kurangBayar) {
                        toast.warning('Pembayaran belum lunas', 'Biaya sewa ' + rupiah(this.harusBayar) + ' harus dibayar di awal.');
                        this.$refs.bayarAwal?.focus();
                        return false;
                    }
                    return true;
                },
            };
        }
    </script>
@endpush
