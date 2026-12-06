<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Uang muka (DP) yang dibayar saat booking/sewa dibuat.
 * Saat pengembalian customer hanya membayar sisa: total - dp (kolom `bayar` = uang yang diterima saat itu).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('sewa', 'dp')) {
            Schema::table('sewa', function (Blueprint $table) {
                $table->decimal('dp', 15, 0)->default(0)->after('ket_diskon');
            });
        }
    }

    public function down(): void
    {
        Schema::table('sewa', fn (Blueprint $table) => $table->dropColumn('dp'));
    }
};
