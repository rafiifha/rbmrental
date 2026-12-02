<?php

namespace App\Models;

use App\Support\Upload;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class FotoKondisi extends Model
{
    public const UPLOAD_DIR = 'uploads/kondisi';

    public const SERAH = 'serah';

    public const KEMBALI = 'kembali';

    public const TAHAP = [self::SERAH => 'Serah terima', self::KEMBALI => 'Pengembalian'];

    /** Sisi terpanjang foto setelah disimpan (foto HP diperkecil agar hemat ruang). */
    public const MAKS_PX = 1600;

    protected $table = 'foto_kondisi';

    public const UPDATED_AT = null;

    protected $fillable = ['id_sewa', 'tahap', 'file'];

    public function sewa(): BelongsTo
    {
        return $this->belongsTo(Sewa::class, 'id_sewa', 'id_sewa');
    }

    public function url(): string
    {
        return asset(self::UPLOAD_DIR.'/'.$this->file);
    }

    /** Simpan beberapa foto untuk satu tahap sewa. */
    public static function simpanBanyak(Sewa $sewa, string $tahap, array $files): int
    {
        foreach ($files as $file) {
            static::create(['id_sewa' => $sewa->id_sewa, 'tahap' => $tahap, 'file' => self::simpanFile($file, $sewa->id_sewa.'_'.$tahap)]);
        }

        return count($files);
    }

    public function hapusFile(): void
    {
        Upload::hapus(self::UPLOAD_DIR, $this->file);
    }

    /** Perkecil ke MAKS_PX (JPEG) bila GD tersedia; kalau gagal, simpan file aslinya. */
    private static function simpanFile(UploadedFile $file, string $awalan): string
    {
        $nama = $awalan.'_'.now()->format('YmdHis').'_'.Str::lower(Str::random(6));
        $gambar = function_exists('imagecreatefromstring') ? @imagecreatefromstring((string) file_get_contents($file->getRealPath())) : false;

        if (! $gambar) {
            return Upload::simpan($file, self::UPLOAD_DIR, $nama);
        }

        // Foto HP sering tersimpan miring; putar sesuai EXIF bila tersedia.
        $orientasi = function_exists('exif_read_data') ? (@exif_read_data($file->getRealPath())['Orientation'] ?? 1) : 1;
        $sudut = [3 => 180, 6 => -90, 8 => 90][$orientasi] ?? 0;
        if ($sudut) {
            $gambar = imagerotate($gambar, $sudut, 0);
        }

        [$w, $h] = [imagesx($gambar), imagesy($gambar)];
        $skala = min(1, self::MAKS_PX / max($w, $h));
        if ($skala < 1) {
            $gambar = imagescale($gambar, (int) round($w * $skala), (int) round($h * $skala));
        }

        if (! is_dir($dir = public_path(self::UPLOAD_DIR))) {
            mkdir($dir, 0755, true);
        }
        imagejpeg($gambar, $dir.DIRECTORY_SEPARATOR.$nama.'.jpg', 82);
        imagedestroy($gambar);

        return $nama.'.jpg';
    }
}
