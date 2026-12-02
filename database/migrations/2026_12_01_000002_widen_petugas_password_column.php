<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom password lama hanya VARCHAR(30) dan berisi teks biasa.
 * Hash bcrypt butuh 60 karakter, jadi kolom diperlebar. Password lama
 * di-hash otomatis saat petugas login pertama kali (lihat AuthController).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('petugas', function (Blueprint $table) {
            $table->string('password', 255)->change();
        });
    }

    public function down(): void
    {
        // Tidak dikecilkan kembali: hash bcrypt tidak muat di 30 karakter.
    }
};
