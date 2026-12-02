<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/**
 * Upload disimpan langsung di folder public (img/mobil, uploads) agar file
 * dari aplikasi lama tetap bisa ditampilkan tanpa dipindah.
 */
class Upload
{
    public static function simpan(UploadedFile $file, string $folder, string $namaDasar): string
    {
        $nama = $namaDasar.'.'.strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
        $file->move(public_path($folder), $nama);

        return $nama;
    }

    public static function hapus(string $folder, ?string $nama): void
    {
        if (! $nama || basename($nama) !== $nama) {
            return;
        }

        $path = public_path($folder.DIRECTORY_SEPARATOR.$nama);

        if (is_file($path)) {
            @unlink($path);
        }
    }
}
