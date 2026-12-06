{{-- Pencarian cepat (Ctrl+K). Dibuka lewat event window "buka-palette". --}}
@php
    $menuPalette = collect([
        ['Sewa / booking baru', 'sewa.create'],
        ['Dashboard', 'dashboard'],
        ['Sewa', 'sewa.index'],
        ['Kalender', 'kalender'],
        ['Laporan', 'laporan.index'],
        ['Mobil', 'mobil.index'],
        ['Customer', 'customer.index'],
        ...(auth()->user()->isAdmin() ? [['Petugas', 'petugas.index'], ['Log aktivitas', 'aktivitas']] : []),
        ['Tambah mobil', 'mobil.create'],
        ['Tambah customer', 'customer.create'],
        ['Ganti password', 'password.edit'],
    ])->map(fn ($m) => ['label' => $m[0], 'url' => route($m[1])]);
    $cariPalette = [
        ['label' => 'Sewa berjalan', 'url' => route('sewa.index')],
        ['label' => 'Mobil', 'url' => route('mobil.index')],
        ['label' => 'Customer', 'url' => route('customer.index')],
        ['label' => 'Laporan', 'url' => route('laporan.index')],
    ];
@endphp
<div x-data="palette({ menu: @js($menuPalette), cari: @js($cariPalette) })" x-cloak x-show="open"
     @buka-palette.window="buka()" @keydown.window.ctrl.k.prevent="buka()" @keydown.window.meta.k.prevent="buka()" @keydown.escape.window="open = false"
     class="fixed inset-0 z-[80] flex items-start justify-center p-4 pt-[12vh]" role="dialog" aria-modal="true" aria-label="Pencarian cepat">
    <div class="absolute inset-0 bg-pine/50" @click="open = false"></div>
    <div class="relative w-full max-w-lg overflow-hidden rounded-2xl bg-paper shadow-pop">
        <div class="flex items-center gap-3 border-b border-line px-4">
            <i data-lucide="search" class="size-4 shrink-0 text-muted"></i>
            <input x-ref="q" x-model="q" @input="aktif = 0" type="text" autocomplete="off" aria-label="Cari"
                   @keydown.down.prevent="geser(1)" @keydown.up.prevent="geser(-1)" @keydown.enter.prevent="pilih()"
                   class="h-13 w-full bg-transparent text-sm outline-none placeholder:text-neutral-400" placeholder="Cari menu, mobil, customer, atau ID sewa…">
            <button type="button" class="kbd" @click="open = false">Esc</button>
        </div>
        <div x-ref="daftar" class="max-h-80 overflow-y-auto p-1.5" role="listbox">
            <template x-for="(h, i) in hasil" :key="h.url + h.label">
                <a :href="h.url" role="option" :aria-selected="aktif === i" @mousemove="aktif = i"
                   class="flex items-center justify-between gap-3 rounded-lg px-3 py-2.5 text-sm" :class="aktif === i && 'bg-brand-soft text-brand-dark'">
                    <span class="truncate font-medium" x-text="h.label"></span>
                    <span x-show="aktif === i"><i data-lucide="corner-down-left" class="size-4"></i></span>
                </a>
            </template>
        </div>
    </div>
</div>
