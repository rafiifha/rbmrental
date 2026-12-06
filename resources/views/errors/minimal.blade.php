<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Rent Wheels</title>
    @vite(['resources/css/app.css'])
</head>
<body class="grid h-full place-items-center bg-canvas p-6 text-ink">
    @php
        $pesan = [
            403 => ['Akses ditolak', 'Anda tidak punya izin untuk membuka halaman ini.'],
            404 => ['Halaman tidak ditemukan', 'Alamatnya mungkin salah ketik, atau datanya sudah dihapus.'],
            419 => ['Sesi kedaluwarsa', 'Halaman terlalu lama dibiarkan terbuka. Muat ulang lalu coba lagi.'],
            429 => ['Terlalu banyak percobaan', 'Tunggu sebentar sebelum mencoba lagi.'],
            500 => ['Terjadi kesalahan', 'Ada masalah di server. Coba lagi beberapa saat lagi.'],
            503 => ['Sedang perawatan', 'Aplikasi sedang diperbarui. Silakan kembali sebentar lagi.'],
        ];
        $kode = (int) trim($__env->yieldContent('code'));
        [$judul, $keterangan] = $pesan[$kode] ?? [trim($__env->yieldContent('message')), ''];
    @endphp
    <main class="rise w-full max-w-md text-center">
        <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-pine text-lime shadow-pop">
            <svg xmlns="http://www.w3.org/2000/svg" class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="m21 8-2 2-1.5-3.7A2 2 0 0 0 15.646 5H8.4a2 2 0 0 0-1.903 1.257L5 10 3 8"/><path d="M7 14h.01"/><path d="M17 14h.01"/><rect width="18" height="8" x="3" y="10" rx="2"/><path d="M5 18v2"/><path d="M19 18v2"/></svg>
        </span>
        <p class="mt-8 text-sm font-semibold tabular-nums text-brand">Kode {{ $kode ?: '—' }}</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight">{{ $judul }}</h1>
        @if ($keterangan)
            <p class="mx-auto mt-3 max-w-sm text-sm leading-6 text-muted">{{ $keterangan }}</p>
        @endif
        <div class="mt-8 flex flex-wrap justify-center gap-2">
            <a href="javascript:history.back()" class="btn btn-secondary">Kembali</a>
            <a href="{{ url('/') }}" class="btn btn-primary">Ke dashboard</a>
        </div>
    </main>
</body>
</html>
