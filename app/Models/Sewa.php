<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Alur status: Dipesan (booking) -> Tidak Selesai (berjalan, mobil dibawa customer) -> Selesai.
 * Booking atau sewa berjalan bisa berakhir Batal.
 * Nilai "Tidak Selesai" dipertahankan agar cocok dengan data aplikasi lama.
 */
class Sewa extends Model
{
    public const DIPESAN = 'Dipesan';

    public const TIDAK_SELESAI = 'Tidak Selesai';

    public const SELESAI = 'Selesai';

    public const BATAL = 'Batal';

    protected $table = 'sewa';

    protected $primaryKey = 'id_sewa';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'id_sewa', 'id_customer', 'id_mobil', 'harga', 'durasi_hari', 'subtotal', 'diskon', 'ket_diskon', 'dp', 'denda', 'bayar', 'uang_kembali',
        'tlg_sewa', 'jam_sewa', 'tgl_kembali', 'jam_kembali', 'tgl_pengembalian', 'jam_pengembalian', 'status',
        'catatan_serah', 'catatan_kembali', 'biaya_kerusakan',
    ];

    protected $attributes = [
        'denda' => 0,
        'dp' => 0,
        'bayar' => 0,
        'uang_kembali' => 0,
        'status' => self::TIDAK_SELESAI,
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'durasi_hari' => 'integer',
            'subtotal' => 'integer',
            'diskon' => 'integer',
            'dp' => 'integer',
            'biaya_kerusakan' => 'integer',
            'denda' => 'float',
            'bayar' => 'float',
            'uang_kembali' => 'float',
            'tlg_sewa' => 'date',
            'tgl_kembali' => 'date',
            'tgl_pengembalian' => 'date',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'id_customer', 'id_customer');
    }

    public function mobil(): BelongsTo
    {
        return $this->belongsTo(Mobil::class, 'id_mobil', 'id_mobil');
    }

    public function foto(): HasMany
    {
        return $this->hasMany(FotoKondisi::class, 'id_sewa', 'id_sewa')->orderBy('id');
    }

    public function pengingat(): HasMany
    {
        return $this->hasMany(PengingatEmail::class, 'id_sewa', 'id_sewa')->latest('id');
    }

    // ------------------------------------------------------------ Scope status

    /** Sewa berjalan: mobil sedang dibawa customer. */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q->where('status', self::TIDAK_SELESAI)->orWhereNull('status'));
    }

    public function scopeDipesan(Builder $query): Builder
    {
        return $query->where('status', self::DIPESAN);
    }

    public function scopeSelesai(Builder $query): Builder
    {
        return $query->where('status', self::SELESAI);
    }

    /** Sewa yang memakai jadwal mobil/customer: booking + berjalan. */
    public function scopeMemblokir(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q->whereIn('status', [self::DIPESAN, self::TIDAK_SELESAI])->orWhereNull('status'));
    }

    public function scopeTidakBatal(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q->where('status', '!=', self::BATAL)->orWhereNull('status'));
    }

    /**
     * Sewa yang jadwalnya bertabrakan dengan [mulai, selesai), termasuk jeda antar sewa.
     * Sewa berjalan yang terlambat dianggap terpakai sampai sekarang (mobil belum kembali).
     */
    public function scopeBentrok(Builder $query, CarbonInterface $mulai, CarbonInterface $selesai, ?int $jeda = null): Builder
    {
        $jeda ??= config('rental.jeda_menit');
        $fmt = 'Y-m-d H:i:s';
        $start = "TIMESTAMP(tlg_sewa, COALESCE(jam_sewa, '00:00:00'))";
        $end = "TIMESTAMP(tgl_kembali, COALESCE(jam_kembali, '00:00:00'))";

        return $query->memblokir()
            ->whereRaw("{$start} < ?", [$selesai->copy()->addMinutes($jeda)->format($fmt)])
            ->whereRaw(
                "(CASE WHEN status = ? THEN {$end} ELSE GREATEST({$end}, ?) END) > ?",
                [self::DIPESAN, now()->format($fmt), $mulai->copy()->subMinutes($jeda)->format($fmt)]
            );
    }

    // ------------------------------------------------------------ Status

    public function isDipesan(): bool
    {
        return $this->status === self::DIPESAN;
    }

    public function isBerjalan(): bool
    {
        return $this->status === self::TIDAK_SELESAI || $this->status === null;
    }

    public function isSelesai(): bool
    {
        return $this->status === self::SELESAI;
    }

    public function isBatal(): bool
    {
        return $this->status === self::BATAL;
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->isDipesan() => 'Booking',
            $this->isBerjalan() => 'Berjalan',
            $this->isBatal() => 'Batal',
            default => 'Selesai',
        };
    }

    /** Sewa berjalan yang melewati batas kembali. */
    public function terlambat(): bool
    {
        return $this->isBerjalan() && now()->greaterThan($this->batasKembali());
    }

    /** Booking yang sudah lewat jam mulai tapi mobil belum diambil. */
    public function belumDiambil(): bool
    {
        return $this->isDipesan() && now()->greaterThan($this->mulai());
    }

    // ------------------------------------------------------------ Waktu & biaya

    public function biayaSewa(): float
    {
        return (float) ($this->subtotal ?? $this->harga);
    }

    public function total(): float
    {
        return $this->biayaSewa() + (float) $this->denda + (float) $this->biaya_kerusakan;
    }

    /**
     * Kolom `dp` menyimpan uang yang dibayar di muka (saat sewa/booking dibuat atau diubah).
     * Sejak pembayaran di awal, nilainya = biaya sewa; transaksi lama bisa 0 atau sebagian.
     */
    public function lunasDiMuka(): bool
    {
        return (int) $this->dp > 0 && (int) $this->dp >= $this->biayaSewa();
    }

    /** Yang masih harus dibayar (saat kembali: denda/kerusakan, atau kekurangan transaksi lama). */
    public function sisaTagihan(): float
    {
        return max(0, $this->total() - (int) $this->dp);
    }

    /** Uang yang sudah diterima dari customer (di muka + saat kembali, tanpa kembalian). */
    public function totalDibayar(): float
    {
        return (int) $this->dp + max(0, (float) $this->bayar - (float) $this->uang_kembali);
    }

    public function statusBayar(): string
    {
        return match (true) {
            $this->isSelesai(), $this->lunasDiMuka() => 'Lunas',
            (int) $this->dp > 0 => 'DP',
            default => 'Belum bayar',
        };
    }

    public function mulai(): Carbon
    {
        return Carbon::parse($this->tlg_sewa->format('Y-m-d').' '.($this->jam_sewa ?: '00:00:00'));
    }

    public function batasKembali(): Carbon
    {
        return Carbon::parse($this->tgl_kembali->format('Y-m-d').' '.($this->jam_kembali ?: '00:00:00'));
    }

    /** Akhir pemakaian mobil sebenarnya (untuk kalender). */
    public function akhirPemakaian(): Carbon
    {
        if ($this->isSelesai() && $this->tgl_pengembalian) {
            return Carbon::parse($this->tgl_pengembalian->format('Y-m-d').' '.($this->jam_pengembalian ?: '00:00:00'));
        }

        return $this->terlambat() ? now() : $this->batasKembali();
    }

    /** Format ID: SW + yymmdd + nomor urut 3 digit per hari, contoh SW250803001. */
    public static function nextId(?CarbonInterface $tanggal = null): string
    {
        $prefix = 'SW'.($tanggal ?? now())->format('ymd');

        $last = static::where('id_sewa', 'like', $prefix.'%')->max('id_sewa');
        $urut = $last ? (int) substr($last, -3) + 1 : 1;

        return $prefix.str_pad((string) $urut, 3, '0', STR_PAD_LEFT);
    }

    /** Jumlah hari tertagih: setiap 24 jam yang dimulai dihitung 1 hari, minimal 1 hari. */
    public static function hitungDurasi(CarbonInterface $mulai, CarbonInterface $selesai): int
    {
        $menit = max(0, $mulai->diffInMinutes($selesai, false));

        return max(1, (int) ceil($menit / 1440));
    }

    /**
     * Denda keterlambatan:
     *  - tidak ada denda selama keterlambatan <= toleransi;
     *  - tiap hari penuh terlambat = denda maksimal harian (default 1x harga);
     *  - sisa jam = 10% harga per jam (dibulatkan ke atas), tapi tidak melebihi denda maksimal harian.
     *
     * @return array{denda: float, hari: int, jam: int, menit: int}
     */
    public static function hitungDenda(float $harga, CarbonInterface $batasKembali, CarbonInterface $dikembalikan): array
    {
        $menit = (int) $batasKembali->diffInMinutes($dikembalikan, false);

        if ($menit <= config('rental.toleransi_menit')) {
            return ['denda' => 0.0, 'hari' => 0, 'jam' => 0, 'menit' => max(0, $menit)];
        }

        $perJam = $harga * config('rental.denda_per_jam_persen') / 100;
        $maksHarian = $harga * config('rental.denda_maks_per_hari_persen') / 100;

        $hari = intdiv($menit, 1440);
        $jam = (int) ceil(($menit - $hari * 1440) / 60);

        $denda = $hari * $maksHarian + min($jam * $perJam, $maksHarian);

        return ['denda' => round($denda, 2), 'hari' => $hari, 'jam' => $jam, 'menit' => $menit];
    }
}
