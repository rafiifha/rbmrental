<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    public const UPLOAD_DIR = 'uploads';

    protected $table = 'customer';

    protected $primaryKey = 'id_customer';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['id_customer', 'nama_customer', 'gender', 'no_telpon', 'no_identitas', 'email', 'alamat', 'foto_identitas'];

    protected $attributes = ['blacklist' => false];

    protected function casts(): array
    {
        return ['blacklist' => 'boolean', 'tgl_blacklist' => 'datetime'];
    }

    public function sewa(): HasMany
    {
        return $this->hasMany(Sewa::class, 'id_customer', 'id_customer');
    }

    /** Masih punya sewa berjalan atau booking yang belum selesai. */
    public function punyaSewaTerbuka(): bool
    {
        return $this->sewa()->memblokir()->exists();
    }

    public static function nextId(): int
    {
        return (int) static::max('id_customer') + 1;
    }

    public function fotoUrl(): ?string
    {
        return $this->foto_identitas ? asset(self::UPLOAD_DIR.'/'.$this->foto_identitas) : null;
    }
}
