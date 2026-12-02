<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Harga sewa sekarang dihitung per hari: subtotal = harga harian x durasi_hari.
 *
 * Transaksi lama dihitung dengan aturan lama (total = 1x harga), jadi subtotal
 * transaksi lama diisi sama dengan harga agar laporan historis tidak berubah.
 * Kolom uang juga diperlebar agar sewa panjang tidak melebihi batas DECIMAL(10,2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sewa', function (Blueprint $table) {
            if (! Schema::hasColumn('sewa', 'durasi_hari')) {
                $table->unsignedSmallInteger('durasi_hari')->nullable()->after('harga');
            }
            if (! Schema::hasColumn('sewa', 'subtotal')) {
                $table->decimal('subtotal', 15, 0)->nullable()->after('durasi_hari');
            }
        });

        Schema::table('sewa', function (Blueprint $table) {
            $table->decimal('denda', 15, 2)->default(0)->change();
            $table->decimal('bayar', 15, 2)->default(0)->change();
            $table->decimal('uang_kembali', 15, 2)->default(0)->change();
        });

        foreach (DB::table('sewa')->whereNull('subtotal')->get() as $row) {
            $mulai = strtotime($row->tlg_sewa.' '.($row->jam_sewa ?: '00:00:00'));
            $selesai = strtotime($row->tgl_kembali.' '.($row->jam_kembali ?: '00:00:00'));
            $hari = max(1, (int) ceil(($selesai - $mulai) / 86400));

            DB::table('sewa')->where('id_sewa', $row->id_sewa)->update([
                'durasi_hari' => $hari,
                'subtotal' => $row->harga, // aturan lama: dibayar 1x harga
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('sewa', function (Blueprint $table) {
            $table->dropColumn(['durasi_hari', 'subtotal']);
        });
    }
};
