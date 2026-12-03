<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Rent Wheels</title>
    @include('partials.flash')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-paper">
<div class="grid min-h-full lg:grid-cols-2">
    {{-- Panel kiri --}}
    <div class="relative hidden overflow-hidden bg-pine text-white lg:flex lg:flex-col">
        <div class="relative z-10 p-12">
            <div class="flex items-center gap-3">
                <span class="grid size-9 place-items-center rounded-lg bg-lime text-pine"><i data-lucide="car" class="size-5"></i></span>
                <span class="text-lg font-semibold tracking-tight">Rent Wheels</span>
            </div>
            <p class="mt-14 max-w-md text-4xl font-semibold leading-tight tracking-tight">Armada, sewa, dan pengembalian dalam satu tempat.</p>
        </div>
        <svg class="absolute inset-x-0 bottom-0 h-[58%] w-full" viewBox="0 0 720 520" preserveAspectRatio="xMidYMax slice" aria-hidden="true">
            <circle cx="530" cy="190" r="92" fill="#c6f05a"/>
            <path d="M0 300C110 210 210 220 320 285S560 220 720 270V520H0Z" fill="#14463a"/>
            <path d="M0 350C150 290 280 330 400 345S620 300 720 330V520H0Z" fill="#0f6b52"/>
            <path d="M0 404H720V520H0Z" fill="#091d18"/>
            <path class="jalan" d="M-120 478H900" stroke="#c6f05a" stroke-width="5" stroke-dasharray="56 44"/>
            <g transform="translate(170 282)">
                <ellipse cx="190" cy="156" rx="200" ry="8" fill="#04110d"/>
                <path d="M8 128C2 100 8 82 34 76L88 66 132 24C142 15 154 11 168 11H244C262 11 275 16 287 28L322 64 352 71C374 76 382 92 378 128Z" fill="#f6f9f7"/>
                <path d="M8 128C5 114 5 104 8 96H379C381 105 380 116 378 128Z" fill="#c3cfc7"/>
                <path d="M106 66 143 31C150 25 158 23 168 23H196V66ZM208 23H243C257 23 267 27 276 36L304 66H208Z" fill="#14463a"/>
                <path d="M202 70V124M216 80H234M112 80H130" stroke="#8b9a92" stroke-width="3" stroke-linecap="round"/>
                <path d="M358 82C370 85 375 91 376 99H352Z" fill="#c6f05a"/><path d="M9 88H26V101H7Z" fill="#c8251f"/>
                <g class="roda"><circle cx="88" cy="126" r="30" fill="#091d18"/><circle cx="88" cy="126" r="16" fill="#dde5df"/><path d="M88 110V142M72 126H104" stroke="#66766e" stroke-width="4"/></g>
                <g class="roda"><circle cx="300" cy="126" r="30" fill="#091d18"/><circle cx="300" cy="126" r="16" fill="#dde5df"/><path d="M300 110V142M284 126H316" stroke="#66766e" stroke-width="4"/></g>
            </g>
        </svg>
        <style>
            .jalan { animation: jalan 1.1s linear infinite; }
            .roda { transform-box: fill-box; transform-origin: center; animation: roda 1.4s linear infinite; }
            @keyframes jalan { to { transform: translateX(-100px); } }
            @keyframes roda { to { transform: rotate(360deg); } }
        </style>
    </div>

    {{-- Form --}}
    <div class="flex items-center justify-center px-6 py-12">
        <div class="w-full max-w-sm">
            <div class="mb-10 flex items-center gap-3 lg:hidden">
                <span class="grid size-9 place-items-center rounded-lg bg-pine text-lime"><i data-lucide="car" class="size-5"></i></span>
                <span class="text-lg font-semibold tracking-tight">Rent Wheels</span>
            </div>

            <h1 class="text-2xl font-semibold tracking-tight">Selamat datang kembali</h1>
            <p class="mt-1.5 text-sm text-muted">Masuk dengan akun petugas Anda.</p>

            <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5" x-data="{ show: false }">
                @csrf
                <div>
                    <label class="label" for="username">Username</label>
                    <div class="input-group">
                        <i data-lucide="user"></i>
                        <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus
                               autocomplete="username" class="input @error('username') input-invalid @enderror" placeholder="username">
                    </div>
                </div>
                <div>
                    <label class="label" for="password">Password</label>
                    <div class="input-group">
                        <i data-lucide="lock"></i>
                        <input id="password" name="password" :type="show ? 'text' : 'password'" type="password" required
                               autocomplete="current-password" class="input pr-11" placeholder="••••••••">
                        <button type="button" @click="show = !show" class="absolute right-2 top-1/2 grid size-7 -translate-y-1/2 place-items-center rounded-md text-neutral-400 hover:text-ink"
                                :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'">
                            <span x-show="!show"><i data-lucide="eye" class="size-4"></i></span>
                            <span x-show="show" x-cloak><i data-lucide="eye-off" class="size-4"></i></span>
                        </button>
                    </div>
                </div>
                <label class="flex items-center gap-2.5 text-sm text-neutral-700">
                    <input type="checkbox" name="ingat" value="1" class="size-4 rounded border-line accent-brand">
                    Ingat saya
                </label>
                <button type="submit" class="btn btn-primary h-11 w-full" data-loading="Masuk...">
                    Masuk <i data-lucide="arrow-right"></i>
                </button>
            </form>

            <p class="mt-8 text-center text-xs text-muted">Belum punya akun? Minta petugas lain menambahkan Anda di menu <b class="text-ink">Petugas</b>.</p>
        </div>
    </div>
</div>
@include('partials.overlays')
</body>
</html>
