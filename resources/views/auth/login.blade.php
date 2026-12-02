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
    <div class="relative hidden overflow-hidden bg-ink p-12 text-white lg:flex lg:flex-col">
        <div class="absolute inset-0 opacity-[.07]"
             style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 28px 28px"></div>
        <div class="relative flex items-center gap-3">
            <span class="grid size-9 place-items-center rounded-lg bg-white text-ink"><i data-lucide="car" class="size-5"></i></span>
            <span class="text-lg font-semibold tracking-tight">Rent Wheels</span>
        </div>
        <div class="relative mt-auto max-w-md">
            <p class="text-4xl font-semibold leading-tight tracking-tight">Kelola armada, sewa, dan pengembalian dalam satu tempat.</p>
            <p class="mt-4 text-neutral-400">Your Journey, Our Priority.</p>
            <div class="mt-10 grid grid-cols-3 gap-6 border-t border-white/10 pt-6 text-sm">
                <div><i data-lucide="car-front" class="mb-2 size-5 text-neutral-400"></i>Data mobil</div>
                <div><i data-lucide="key-round" class="mb-2 size-5 text-neutral-400"></i>Sewa &amp; denda</div>
                <div><i data-lucide="file-text" class="mb-2 size-5 text-neutral-400"></i>Laporan</div>
            </div>
        </div>
    </div>

    {{-- Form --}}
    <div class="flex items-center justify-center px-6 py-12">
        <div class="w-full max-w-sm">
            <div class="mb-10 flex items-center gap-3 lg:hidden">
                <span class="grid size-9 place-items-center rounded-lg bg-ink text-white"><i data-lucide="car" class="size-5"></i></span>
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
                    <input type="checkbox" name="ingat" value="1" class="size-4 rounded border-line accent-ink">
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
