<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengingatEmail extends Model
{
    public const KONFIRMASI = 'konfirmasi';

    public const AMBIL = 'ambil';

    public const KEMBALI = 'kembali';

    public const TERLAMBAT = 'terlambat';

    public const NOTA = 'nota';

    public const LABEL = [
        self::KONFIRMASI => 'Konfirmasi booking',
        self::AMBIL => 'Pengingat ambil',
        self::KEMBALI => 'Pengingat kembali',
        self::TERLAMBAT => 'Pemberitahuan terlambat',
        self::NOTA => 'Nota',
    ];

    protected $table = 'pengingat_email';

    public const UPDATED_AT = null;

    protected $fillable = ['id_sewa', 'jenis', 'email', 'status', 'error'];

    public function sewa(): BelongsTo
    {
        return $this->belongsTo(Sewa::class, 'id_sewa', 'id_sewa');
    }

    public function label(): string
    {
        return self::LABEL[$this->jenis] ?? $this->jenis;
    }
}
