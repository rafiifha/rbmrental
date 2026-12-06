<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogAktivitas extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'log_aktivitas';

    protected $guarded = ['id'];

    /** Label & warna badge tiap aksi, juga dipakai untuk filter. */
    public const AKSI = [
        'sewa_buat' => ['Sewa dibuat', 'info'],
        'booking_buat' => ['Booking dibuat', 'warn'],
        'sewa_ubah' => ['Sewa diubah', 'light'],
        'sewa_serah' => ['Mobil diserahkan', 'info'],
        'sewa_batal' => ['Dibatalkan', 'danger'],
        'sewa_kembali' => ['Dikembalikan', 'ok'],
        'sewa_hapus' => ['Transaksi dihapus', 'danger'],
        'customer_buat' => ['Customer ditambah', 'light'],
        'customer_ubah' => ['Customer diubah', 'light'],
        'customer_hapus' => ['Customer dihapus', 'danger'],
        'blacklist' => ['Blacklist', 'danger'],
        'blacklist_cabut' => ['Blacklist dicabut', 'ok'],
        'mobil_buat' => ['Mobil ditambah', 'light'],
        'mobil_ubah' => ['Mobil diubah', 'light'],
        'mobil_hapus' => ['Mobil dihapus', 'danger'],
        'mobil_servis' => ['Servis dicatat', 'light'],
        'petugas_buat' => ['Petugas ditambah', 'light'],
        'petugas_hapus' => ['Petugas dihapus', 'danger'],
        'petugas_peran' => ['Peran diubah', 'warn'],
        'login' => ['Login', 'light'],
        'login_gagal' => ['Login gagal', 'danger'],
    ];

    protected function casts(): array
    {
        return ['rincian' => 'array', 'created_at' => 'datetime'];
    }

    public function label(): string
    {
        return self::AKSI[$this->aksi][0] ?? $this->aksi;
    }

    public function badge(): string
    {
        return 'badge-'.(self::AKSI[$this->aksi][1] ?? 'light');
    }

    /** Link ke data yang bersangkutan, bila masih ada halamannya. */
    public function url(): ?string
    {
        return match ($this->subjek) {
            'sewa' => route('laporan.index', ['search' => $this->subjek_id]),
            'customer' => Customer::whereKey($this->subjek_id)->exists() ? route('customer.edit', $this->subjek_id) : null,
            'mobil' => Mobil::whereKey($this->subjek_id)->exists() ? route('mobil.edit', $this->subjek_id) : null,
            default => null,
        };
    }
}
