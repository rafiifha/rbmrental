@extends('layouts.app')

@section('title', 'Pengembalian')
@section('heading', 'Pengembalian mobil')
@section('subheading', $sewa->id_sewa.' · '.($sewa->customer->nama_customer ?? '-'))
@section('back', route('sewa.index'))

@section('content')
    <form method="POST" action="{{ route('pengembalian.store', $sewa) }}" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-5"
          x-data="kembaliForm({
              harga: {{ (float) $sewa->harga }}, biaya: {{ $sewa->biayaSewa() }}, dp: {{ (int) $sewa->dp }},
              batas: @js($sewa->batasKembali()->format('Y-m-d\TH:i:s')),
              toleransi: {{ (int) config('rental.toleransi_menit') }},
              perJam: {{ (float) config('rental.denda_per_jam_persen') / 100 }},
              maksHari: {{ (float) config('rental.denda_maks_per_hari_persen') / 100 }},
              tgl: @js(old('tgl_pengembalian', now()->format('Y-m-d'))), jam: @js(old('jam_pengembalian', now()->format('H:i'))),
              bayar: @js(old('bayar', '')), kerusakan: @js(old('biaya_kerusakan', '')),
          })"
          data-confirm-title="Proses pengembalian?" data-confirm-text="Ya, proses"
          :data-confirm="(dp > 0 ? (sisa > 0 ? 'Tagihan tambahan ' + rupiah(sisa) + ' (biaya sewa sudah dibayar di muka ' + rupiah(dp) + ')' : 'Tidak ada tagihan tambahan, biaya sewa sudah dibayar di muka') : 'Total yang dibayar ' + rupiah(total)) + '. Mobil akan kembali berstatus tersedia.'">
        @csrf

        {{-- Detail sewa --}}
        <div class="card overflow-hidden lg:col-span-2 lg:self-start">
            <div class="aspect-[21/9] bg-neutral-100 lg:aspect-[16/9]">
                @if ($sewa->mobil?->gambarUrl())
                    <img src="{{ $sewa->mobil->gambarUrl() }}" alt="{{ $sewa->mobil->merk }}" class="size-full object-cover">
                @endif
            </div>
            <div class="p-5">
                <p class="text-lg font-semibold tracking-tight">{{ $sewa->mobil?->merk }}</p>
                <p class="plate mt-0.5">{{ $sewa->mobil?->no_plat }}</p>

                <ol class="relative mt-6 space-y-5 border-l border-line pl-5 text-sm">
                    <li>
                        <span class="absolute -left-[5px] mt-1.5 size-2.5 rounded-full bg-brand"></span>
                        <p class="text-xs text-muted">Mulai sewa</p>
                        <p class="font-medium">{{ $sewa->mulai()->translatedFormat('l, d M Y · H:i') }}</p>
                    </li>
                    <li>
                        <span class="absolute -left-[5px] mt-1.5 size-2.5 rounded-full border-2 border-brand bg-paper"></span>
                        <p class="text-xs text-muted">Batas kembali</p>
                        <p class="font-medium">{{ $sewa->batasKembali()->translatedFormat('l, d M Y · H:i') }}</p>
                    </li>
                </ol>

                <dl class="mt-6 space-y-2 border-t border-line pt-4 text-sm">
                    <div class="flex justify-between"><dt class="text-muted">Customer</dt><dd class="font-medium">{{ $sewa->customer->nama_customer ?? '-' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Telepon</dt><dd class="tabular-nums">{{ $sewa->customer->no_telpon ?? '-' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Harga / hari</dt><dd class="tabular-nums">Rp {{ number_format($sewa->harga, 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Durasi</dt><dd>{{ $sewa->durasi_hari ?? 1 }} hari</dd></div>
                </dl>
            </div>
        </div>

        {{-- Input & hitungan --}}
        <div class="space-y-6 lg:col-span-3">
            <div class="card p-6">
                <h2 class="card-title mb-5">Waktu pengembalian</h2>
                <div class="flex flex-wrap gap-2">
                    <input type="date" name="tgl_pengembalian" x-model="tgl" min="{{ $sewa->tlg_sewa->format('Y-m-d') }}" required
                           class="input flex-1 @error('tgl_pengembalian') input-invalid @enderror">
                    <input type="time" name="jam_pengembalian" x-model="jam" required class="input w-36 @error('jam_pengembalian') input-invalid @enderror">
                    <button type="button" class="btn btn-secondary" @click="sekarang()"><i data-lucide="clock"></i> Sekarang</button>
                </div>
                @error('tgl_pengembalian')<p class="error">{{ $message }}</p>@enderror
                @error('jam_pengembalian')<p class="error">{{ $message }}</p>@enderror

                <div class="mt-5 flex items-center gap-3 rounded-xl p-4 text-sm"
                     :class="denda > 0 ? 'bg-red-50 text-danger' : 'bg-neutral-100 text-ink'">
                    <span x-show="denda > 0"><i data-lucide="triangle-alert" class="size-5"></i></span>
                    <span x-show="denda === 0"><i data-lucide="badge-check" class="size-5"></i></span>
                    <div>
                        <p class="font-medium" x-text="status"></p>
                        <p class="text-xs opacity-80" x-text="keterangan"></p>
                    </div>
                </div>
            </div>

            {{-- Kondisi mobil: bandingkan dengan foto saat serah terima --}}
            @php $fotoSerah = $sewa->foto->where('tahap', 'serah'); @endphp
            <div class="card p-6">
                <div class="mb-4 flex items-center justify-between gap-2">
                    <h2 class="card-title">Kondisi mobil</h2>
                    <a href="{{ route('kondisi.show', $sewa) }}" class="btn btn-ghost btn-sm" target="_blank"><i data-lucide="camera"></i> Semua foto</a>
                </div>
                <p class="mb-2 text-xs font-medium uppercase tracking-wider text-muted">Saat serah terima</p>
                @if ($fotoSerah->isNotEmpty())
                    <div class="flex gap-2 overflow-x-auto pb-1">
                        @foreach ($fotoSerah as $f)
                            <img src="{{ $f->url() }}" alt="" data-preview data-title="Serah terima" class="h-20 w-28 shrink-0 cursor-zoom-in rounded-lg bg-neutral-100 object-cover">
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-muted">Tidak ada foto serah terima.</p>
                @endif
                @if ($sewa->catatan_serah)
                    <p class="mt-2 text-sm"><span class="text-muted">Catatan:</span> {{ $sewa->catatan_serah }}</p>
                @endif

                <div class="mt-5 space-y-4 border-t border-line pt-5">
                    <div>
                        <label class="label">Foto saat dikembalikan <span class="font-normal text-muted">(opsional)</span></label>
                        <input type="file" name="foto[]" accept="image/*" capture="environment" multiple class="input h-auto py-2 text-sm">
                        @error('foto')<p class="error">{{ $message }}</p>@enderror
                        @error('foto.*')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div class="grid gap-4 sm:grid-cols-5">
                        <div class="sm:col-span-3">
                            <label class="label" for="catatan_kembali">Catatan kondisi / kerusakan</label>
                            <input id="catatan_kembali" name="catatan_kembali" value="{{ old('catatan_kembali') }}" maxlength="255" class="input @error('catatan_kembali') input-invalid @enderror"
                                   placeholder="Mis. baret baru bumper belakang">
                            @error('catatan_kembali')<p class="error">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label" for="biaya_kerusakan">Biaya kerusakan</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-muted">Rp</span>
                                <input id="biaya_kerusakan" name="biaya_kerusakan" type="number" min="0" step="1000" x-model="kerusakan" class="input pl-10 tabular-nums" placeholder="0">
                            </div>
                            @error('biaya_kerusakan')<p class="error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="card p-6">
                <h2 class="card-title mb-5">Pembayaran</h2>
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted">Biaya sewa <span class="text-xs">({{ $sewa->durasi_hari ?? 1 }} hari)</span></dt>
                        <dd class="tabular-nums">{{ 'Rp '.number_format($sewa->biayaSewa(), 0, ',', '.') }}</dd>
                    </div>
                    @if ($sewa->diskon > 0)
                        <p class="-mt-2 text-right text-xs text-muted">sudah dipotong diskon Rp {{ number_format($sewa->diskon, 0, ',', '.') }} ({{ $sewa->ket_diskon }})</p>
                    @endif
                    <div class="flex justify-between">
                        <dt class="text-muted">Denda keterlambatan</dt>
                        <dd class="tabular-nums" :class="denda > 0 && 'text-danger font-medium'" x-text="(denda > 0 ? '+ ' : '') + rupiah(denda)"></dd>
                    </div>
                    <div class="flex justify-between" x-show="biayaRusak > 0" x-cloak>
                        <dt class="text-muted">Biaya kerusakan</dt>
                        <dd class="tabular-nums font-medium text-danger" x-text="'+ ' + rupiah(biayaRusak)"></dd>
                    </div>
                    <div class="flex items-end justify-between border-t border-line pt-4">
                        <dt class="font-medium">Total</dt>
                        <dd class="tabular-nums" :class="dp > 0 ? 'text-lg font-medium' : 'text-3xl font-semibold tracking-tight'" x-text="rupiah(total)"></dd>
                    </div>
                    @if ($sewa->dp > 0)
                        <div class="flex justify-between">
                            <dt class="text-muted">Dibayar di muka</dt>
                            <dd class="tabular-nums text-brand" x-text="'− ' + rupiah(dp)"></dd>
                        </div>
                        <div class="flex items-end justify-between border-t border-line pt-4">
                            <dt class="font-medium">Tagihan tambahan</dt>
                            <dd class="text-3xl font-semibold tracking-tight tabular-nums" x-text="rupiah(sisa)"></dd>
                        </div>
                    @endif
                </dl>

                <p x-show="sisa === 0" class="mt-6 flex items-center gap-2 rounded-xl bg-brand-soft px-4 py-3 text-sm font-medium text-brand-dark">
                    <i data-lucide="circle-check" class="size-4 shrink-0"></i> Lunas. Tidak ada yang perlu dibayar saat pengembalian.
                </p>
                <div class="mt-6" x-show="sisa > 0">
                    <label class="label" for="bayar">Uang diterima</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-muted">Rp</span>
                        <input id="bayar" name="bayar" type="number" min="0" step="1000" x-model="bayar" :disabled="sisa === 0"
                               class="input h-12 pl-10 text-lg tabular-nums @error('bayar') input-invalid @enderror" :placeholder="Math.round(sisa)">
                    </div>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <button type="button" class="btn btn-secondary btn-sm" @click="bayar = Math.round(sisa)">Uang pas</button>
                        <template x-for="n in pecahan" :key="n">
                            <button type="button" class="btn btn-secondary btn-sm tabular-nums" @click="bayar = n" x-text="rupiah(n)"></button>
                        </template>
                    </div>
                    @error('bayar')<p class="error">{{ $message }}</p>@enderror
                    <div class="mt-4 flex justify-between rounded-xl bg-neutral-50 px-4 py-3 text-sm" x-show="bayar !== ''">
                        <span class="text-muted">Kembalian</span>
                        <span class="font-semibold tabular-nums" :class="kurang && 'text-danger'"
                              x-text="kurang ? 'Kurang ' + rupiah(sisa - bayar) : rupiah(bayar - sisa)"></span>
                    </div>
                </div>

                <button class="btn btn-primary mt-6 h-11 w-full" data-loading="Memproses..." :disabled="kurang">
                    <i data-lucide="check"></i> Proses pengembalian
                </button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        // Hanya pratinjau. Angka final dihitung ulang di server (Sewa::hitungDenda).
        function kembaliForm(c) {
            return {
                ...c,
                sekarang() {
                    const d = new Date(), p = n => String(n).padStart(2, '0');
                    this.tgl = `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
                    this.jam = `${p(d.getHours())}:${p(d.getMinutes())}`;
                },
                get menit() {
                    return Math.round((new Date(`${this.tgl}T${this.jam || '00:00'}`) - new Date(this.batas)) / 60000);
                },
                get rincian() {
                    const m = this.menit;
                    if (isNaN(m) || m <= this.toleransi) return { denda: 0, hari: 0, jam: 0 };
                    const hari = Math.floor(m / 1440), jam = Math.ceil((m - hari * 1440) / 60);
                    const denda = hari * this.harga * this.maksHari + Math.min(jam * this.harga * this.perJam, this.harga * this.maksHari);
                    return { denda, hari, jam };
                },
                get denda() { return this.rincian.denda },
                get biayaRusak() { return Math.max(0, Number(this.kerusakan) || 0) },
                get total() { return this.biaya + this.denda + this.biayaRusak },
                get sisa() { return Math.max(0, this.total - this.dp) },
                get kurang() { return this.bayar !== '' && Number(this.bayar) < this.sisa },
                get status() {
                    const m = this.menit;
                    if (isNaN(m)) return '—';
                    if (m <= 0) return 'Tepat waktu';
                    if (m <= this.toleransi) return 'Terlambat ' + m + ' menit — masih dalam toleransi';
                    const { hari, jam } = this.rincian;
                    return 'Terlambat ' + (hari ? hari + ' hari ' : '') + (jam ? jam + ' jam' : '');
                },
                get keterangan() {
                    if (this.denda === 0) return 'Tidak ada denda.';
                    const { hari, jam } = this.rincian;
                    const parts = [];
                    if (hari) parts.push(hari + ' hari × ' + rupiah(this.harga * this.maksHari));
                    if (jam) parts.push(jam + ' jam × ' + rupiah(this.harga * this.perJam) + (jam * this.perJam > this.maksHari ? ' (dibatasi maks. 1 hari)' : ''));
                    return parts.join(' + ');
                },
                get pecahan() {
                    const t = this.sisa, opsi = new Set();
                    [50000, 100000].forEach(s => opsi.add(Math.ceil(t / s) * s));
                    opsi.add(Math.ceil(t / 500000) * 500000);
                    return [...opsi].filter(n => n > Math.round(t)).sort((a, b) => a - b).slice(0, 3);
                },
            };
        }
    </script>
@endpush
