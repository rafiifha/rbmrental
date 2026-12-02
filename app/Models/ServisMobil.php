<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServisMobil extends Model
{
    protected $table = 'servis_mobil';

    public const UPDATED_AT = null;

    protected $fillable = ['id_mobil', 'tanggal', 'catatan', 'biaya'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'biaya' => 'integer'];
    }

    public function mobil(): BelongsTo
    {
        return $this->belongsTo(Mobil::class, 'id_mobil', 'id_mobil');
    }
}
