<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · Rent Wheels</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='8' fill='%230d2a23'/><text x='16' y='22' font-size='16' font-family='Arial' font-weight='700' fill='%23c6f05a' text-anchor='middle'>R</text></svg>">
    @include('partials.flash')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full" x-data="{ nav: false }" @keydown.escape.window="nav = false"
      x-effect="document.body.classList.toggle('sidebar-ciut', $store.sidebar.ciut)">
<div id="progress-bar" class="progress-bar" aria-hidden="true"></div>
{{-- Pulihkan status sidebar sebelum Alpine jalan, agar tidak "melompat" saat halaman dibuka --}}
<script>if (localStorage.getItem('sidebar-ciut') === '1') document.body.classList.add('sidebar-ciut');</script>

@php
    $menu = [
        ['Utama', [
            ['dashboard', 'dashboard', 'layout-dashboard', 'Dashboard'],
            ['sewa.index', 'sewa.*|pengembalian.*', 'key-round', 'Sewa'],
            ['kalender', 'kalender', 'calendar-days', 'Kalender'],
            ['laporan.index', 'laporan.*', 'file-text', 'Laporan'],
        ]],
        ['Data', [
            ['mobil.index', 'mobil.*', 'car-front', 'Mobil'],
            ['customer.index', 'customer.*', 'users', 'Customer'],
        ]],
        ...(auth()->user()->isAdmin() ? [['Admin', [
            ['petugas.index', 'petugas.*', 'user-cog', 'Petugas'],
            ['aktivitas', 'aktivitas', 'history', 'Log aktivitas'],
        ]]] : []),
    ];
    $sewaAktifCount = \App\Models\Sewa::memblokir()->count();
@endphp

{{-- Overlay sidebar (mobile) --}}
<div x-cloak x-show="nav" x-transition.opacity class="fixed inset-0 z-40 bg-black/50 backdrop-blur-sm lg:hidden" @click="nav = false"></div>

{{-- Sidebar --}}
<aside class="sidebar fixed inset-y-0 left-0 z-50 vt-sidebar flex w-64 flex-col bg-pine text-white transition-[transform,width] duration-300 ease-(--ease-out-soft) lg:translate-x-0"
       :class="nav ? 'translate-x-0' : '-translate-x-full'">
    <div class="flex h-16 items-center gap-3 px-6 [.sidebar-ciut_&]:lg:justify-center [.sidebar-ciut_&]:lg:px-0">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3 rounded-lg focus-visible:outline-2 focus-visible:outline-lime">
            <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-lime text-pine"><i data-lucide="car" class="size-[18px]"></i></span>
            <span class="sidebar-teks truncate text-[15px] font-semibold tracking-tight">Rent Wheels</span>
        </a>
        <button type="button" class="ml-auto grid size-8 place-items-center rounded-lg text-white/50 transition hover:bg-white/10 hover:text-white lg:hidden" @click="nav = false" aria-label="Tutup menu">
            <i data-lucide="x" class="size-[18px]"></i>
        </button>
    </div>

    <nav class="flex-1 overflow-y-auto overflow-x-hidden px-3 pb-4">
        @foreach ($menu as [$section, $items])
            <div class="nav-section"><span class="sidebar-teks">{{ $section }}</span></div>
            <div class="space-y-0.5">
                @foreach ($items as [$route, $pattern, $icon, $label])
                    <a href="{{ route($route) }}" class="nav-link {{ request()->routeIs(...explode('|', $pattern)) ? 'active' : '' }}"
                       :data-tip="$store.sidebar.ciut ? @js($label) : null" data-tip-side="right" aria-label="{{ $label }}">
                        <i data-lucide="{{ $icon }}"></i>
                        <span class="sidebar-teks flex-1">{{ $label }}</span>
                        @if ($route === 'sewa.index' && $sewaAktifCount)
                            <span class="nav-count rounded-md bg-white/12 px-1.5 text-[11px] font-semibold tabular-nums">{{ $sewaAktifCount }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>

    <div class="space-y-2 border-t border-white/10 p-3">
        <a href="{{ route('sewa.create') }}" class="btn btn-lime w-full [.sidebar-ciut_&]:lg:px-0"
           :data-tip="$store.sidebar.ciut ? 'Sewa baru' : null" data-tip-side="right" aria-label="Sewa baru">
            <i data-lucide="plus"></i> <span class="sidebar-teks">Sewa baru</span>
        </a>
        <button type="button" @click="$store.sidebar.toggle()" class="hidden h-9 w-full items-center gap-3 rounded-xl px-3 text-xs font-medium text-white/50 transition hover:bg-white/6 hover:text-white lg:flex [.sidebar-ciut_&]:justify-center [.sidebar-ciut_&]:px-0"
                :aria-label="$store.sidebar.ciut ? 'Lebarkan menu' : 'Ciutkan menu'" :data-tip="$store.sidebar.ciut ? 'Lebarkan menu' : null" data-tip-side="right">
            <i data-lucide="panel-left-close" class="size-[18px] shrink-0 transition-transform duration-300 [.sidebar-ciut_&]:rotate-180"></i>
            <span class="sidebar-teks">Ciutkan menu</span>
        </button>
    </div>
</aside>

<div class="konten transition-[padding] duration-300 ease-(--ease-out-soft) lg:pl-64">
    {{-- Topbar --}}
    <header class="vt-topbar sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-line/80 bg-paper/80 px-4 backdrop-blur-xl backdrop-saturate-150 sm:px-8">
        <button type="button" class="btn btn-ghost btn-icon -ml-2 lg:hidden" @click="nav = true" aria-label="Buka menu">
            <i data-lucide="menu"></i>
        </button>

        <div class="min-w-0 flex-1">
            <button type="button" @click="$dispatch('buka-palette')"
                    class="flex h-10 w-full max-w-md items-center gap-2.5 rounded-xl bg-neutral-100 px-3.5 text-sm text-muted transition hover:bg-neutral-200/70 focus-visible:outline-2 focus-visible:outline-brand">
                <i data-lucide="search" class="size-4 shrink-0"></i>
                <span class="flex-1 truncate text-left">Cari menu, mobil, atau customer</span>
                <span class="kbd hidden !bg-paper sm:inline">Ctrl K</span>
            </button>
        </div>

        <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
            <button type="button" @click="open = !open" class="flex items-center gap-2.5 rounded-xl py-1.5 pl-1.5 pr-2.5 hover:bg-neutral-100 transition">
                <span class="grid size-8 place-items-center rounded-full bg-brand text-xs font-semibold text-white">
                    {{ \Illuminate\Support\Str::of(auth()->user()->nama_petugas)->explode(' ')->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->join('') }}
                </span>
                <span class="hidden text-left sm:block">
                    <span class="block text-sm font-medium leading-tight">{{ auth()->user()->nama_petugas }}</span>
                    <span class="block text-xs leading-tight text-muted">{{ '@'.auth()->user()->username }}{{ auth()->user()->isAdmin() ? ' · Admin' : '' }}</span>
                </span>
                <i data-lucide="chevron-down" class="size-4 text-muted"></i>
            </button>
            <div x-cloak x-show="open" x-transition.origin.top.right
                 class="absolute right-0 mt-2 w-56 overflow-hidden rounded-xl border border-line bg-paper p-1.5 shadow-pop">
                <a href="{{ route('password.edit') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm hover:bg-neutral-100">
                    <i data-lucide="lock" class="size-4 text-muted"></i> Ganti password
                </a>
                <form method="POST" action="{{ route('logout') }}" data-confirm="Anda akan keluar dari aplikasi." data-confirm-title="Keluar?" data-confirm-text="Keluar">
                    @csrf
                    <button class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm hover:bg-neutral-100">
                        <i data-lucide="log-out" class="size-4 text-muted"></i> Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-8">
        <div class="rise mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                @hasSection('back')
                    <a href="@yield('back')" class="group mb-3 inline-flex items-center gap-1.5 rounded-lg text-sm font-medium text-muted transition hover:text-ink">
                        <i data-lucide="arrow-left" class="size-4 transition-transform group-hover:-translate-x-0.5"></i> Kembali
                    </a>
                @endif
                <h1 class="text-[1.65rem] font-semibold leading-tight tracking-[-0.02em]">@yield('heading')</h1>
                @hasSection('subheading')<p class="mt-1.5 max-w-2xl text-sm text-muted">@yield('subheading')</p>@endif
            </div>
            <div class="flex flex-wrap items-center gap-2">@yield('actions')</div>
        </div>

        <div class="rise" style="--i: 2">
            @yield('content')
        </div>
    </main>
</div>

@include('partials.palette')
@include('partials.overlays')
@stack('scripts')
</body>
</html>
