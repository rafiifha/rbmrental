<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Peran petugas: "admin" boleh mengelola petugas, pengaturan email, dan menghapus data;
 * "petugas" hanya menjalankan operasional harian.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('petugas', 'peran')) {
            return;
        }

        Schema::table('petugas', function (Blueprint $table) {
            $table->string('peran', 10)->default('petugas')->after('password');
        });

        // Akun yang sudah ada sebelumnya punya akses penuh; pertahankan agar tidak ada yang terkunci.
        DB::table('petugas')->update(['peran' => 'admin']);
    }

    public function down(): void
    {
        Schema::table('petugas', fn (Blueprint $table) => $table->dropColumn('peran'));
    }
};
