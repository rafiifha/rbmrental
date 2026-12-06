<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nomor KTP/SIM customer dan daftar hitam (blacklist).
 * Customer yang di-blacklist tidak bisa dipilih untuk sewa/booking baru.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer', function (Blueprint $table) {
            if (! Schema::hasColumn('customer', 'no_identitas')) {
                $table->string('no_identitas', 20)->nullable()->unique()->after('no_telpon');
            }
            if (! Schema::hasColumn('customer', 'blacklist')) {
                $table->boolean('blacklist')->default(false)->after('foto_identitas');
                $table->string('alasan_blacklist', 255)->nullable()->after('blacklist');
                $table->dateTime('tgl_blacklist')->nullable()->after('alasan_blacklist');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customer', function (Blueprint $table) {
            $table->dropUnique(['no_identitas']);
            $table->dropColumn(['no_identitas', 'blacklist', 'alasan_blacklist', 'tgl_blacklist']);
        });
    }
};
