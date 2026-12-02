<?php

use App\Support\Pengingat;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('rental:kirim-pengingat', function () {
    $hasil = Pengingat::jalankan();
    $this->info(sprintf(
        'Pengingat ambil: %d · kembali: %d · terlambat: %d · gagal: %d',
        $hasil['ambil'], $hasil['kembali'], $hasil['terlambat'], $hasil['gagal'],
    ));
})->purpose('Kirim email pengingat ambil/kembali/terlambat yang sudah waktunya');

// Jalankan scheduler dengan `php artisan schedule:work` (atau Task Scheduler Windows: `php artisan schedule:run` tiap menit).
Schedule::command('rental:kirim-pengingat')->everyTenMinutes()->withoutOverlapping();
