<?php

namespace App\Support;

use App\Models\LogAktivitas;
use App\Models\Petugas;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Pencatat log aktivitas. Kegagalan mencatat tidak boleh menggagalkan transaksi,
 * jadi error ditelan (dan dilaporkan ke log Laravel).
 */
class Aktivitas
{
    /**
     * @param  Model|array{0: string, 1: string|int}|null  $subjek  model, atau [jenis, id]
     */
    public static function catat(string $aksi, Model|array|null $subjek, string $keterangan, array $rincian = [], ?Petugas $oleh = null): void
    {
        try {
            $oleh ??= auth()->user();
            [$jenis, $id] = match (true) {
                $subjek instanceof Model => [self::jenis($subjek), (string) $subjek->getKey()],
                is_array($subjek) => [$subjek[0], (string) $subjek[1]],
                default => [null, null],
            };

            LogAktivitas::create([
                'id_petugas' => $oleh?->id_petugas,
                'nama_petugas' => $oleh?->nama_petugas,
                'aksi' => $aksi,
                'subjek' => $jenis,
                'subjek_id' => $id,
                'keterangan' => mb_substr($keterangan, 0, 255),
                'rincian' => $rincian ?: null,
                'ip' => request()?->ip(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Daftar perubahan yang mudah dibaca: ['DP' => ['Rp 200.000', 'Rp 250.000'], ...].
     *
     * @param  array<string, string>  $label  kolom => label
     * @param  array<string, callable>  $format  kolom => fn($nilai): string
     * @return array<string, array{0: string, 1: string}>
     */
    public static function beda(array $lama, array $baru, array $label, array $format = []): array
    {
        $hasil = [];
        foreach ($label as $kolom => $nama) {
            $a = self::nilai($lama[$kolom] ?? null);
            $b = self::nilai($baru[$kolom] ?? null);
            if ($a !== $b) {
                $f = $format[$kolom] ?? fn ($v) => $v === '' ? '—' : $v;
                $hasil[$nama] = [$f($a), $f($b)];
            }
        }

        return $hasil;
    }

    public static function rp(int|float|string|null $n): string
    {
        return 'Rp '.number_format((float) $n, 0, ',', '.');
    }

    private static function nilai(mixed $v): string
    {
        return match (true) {
            $v instanceof CarbonInterface => $v->format('Y-m-d'),
            is_float($v) && floor($v) == $v => (string) (int) $v,
            is_bool($v) => $v ? '1' : '0',
            default => substr(trim((string) $v), 0, 255),
        };
    }

    private static function jenis(Model $m): string
    {
        return match ($m->getTable()) {
            'sewa' => 'sewa', 'customer' => 'customer', 'mobil' => 'mobil', 'petugas' => 'petugas',
            default => $m->getTable(),
        };
    }
}
