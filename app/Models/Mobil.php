<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mobil extends Model
{
    public const UPLOAD_DIR = 'img/mobil';

    public const TERSEDIA = 'Tersedia';

    public const DISEWA = 'Disewa';

    protected $table = 'mobil';

    protected $primaryKey = 'id_mobil';

    public $timestamps = false;

    protected $fillable = ['merk', 'gambar', 'no_plat', 'warna', 'tahun', 'harga', 'status', 'kode_type'];

    protected $attributes = [
        'kode_type' => 0,
        'status' => self::TERSEDIA,
    ];

    protected function casts(): array
    {
        return ['harga' => 'integer'];
    }

    public function sewa(): HasMany
    {
        return $this->hasMany(Sewa::class, 'id_mobil', 'id_mobil');
    }

    public function servis(): HasMany
    {
        return $this->hasMany(ServisMobil::class, 'id_mobil', 'id_mobil')->latest('tanggal');
    }

    /** Data lama mencampur "tersedia"/"Tersedia", jadi pembandingan dibuat tidak peka huruf besar. */
    public function scopeTersedia(Builder $query): Builder
    {
        return $query->whereRaw('LOWER(status) = ?', [strtolower(self::TERSEDIA)]);
    }

    public function isTersedia(): bool
    {
        return strtolower((string) $this->status) === strtolower(self::TERSEDIA);
    }

    public function gambarUrl(): ?string
    {
        return $this->gambar ? asset(self::UPLOAD_DIR.'/'.$this->gambar) : null;
    }
}
