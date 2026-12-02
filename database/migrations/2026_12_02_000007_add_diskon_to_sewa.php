<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Diskon otomatis. subtotal tetap berisi biaya sewa BERSIH (setelah diskon) agar semua
 * laporan pendapatan tidak perlu diubah; kolom diskon menyimpan potongannya untuk rincian.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sewa', function (Blueprint $table) {
            if (! Schema::hasColumn('sewa', 'diskon')) {
                $table->decimal('diskon', 15, 0)->default(0)->after('subtotal');
            }
            if (! Schema::hasColumn('sewa', 'ket_diskon')) {
                $table->string('ket_diskon', 100)->nullable()->after('diskon');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sewa', fn (Blueprint $table) => $table->dropColumn(['diskon', 'ket_diskon']));
    }
};
