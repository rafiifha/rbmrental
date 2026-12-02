<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Skema lama punya FK sewa.harga -> mobil.harga (ON UPDATE CASCADE).
 * Akibatnya mengubah harga mobil ikut mengubah harga di riwayat transaksi,
 * bahkan transaksi mobil lain yang kebetulan harganya sama. FK ini dihapus;
 * harga di tabel sewa adalah harga saat transaksi dibuat.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $ada = collect(Schema::getForeignKeys('sewa'))->contains('name', 'fk_sewa_harga');

        if ($ada) {
            Schema::table('sewa', fn (Blueprint $table) => $table->dropForeign('fk_sewa_harga'));
        }
    }

    public function down(): void
    {
        //
    }
};
