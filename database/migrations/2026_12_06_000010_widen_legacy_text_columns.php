<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom warisan aplikasi lama terlalu sempit (mis. alamat hanya 30 karakter).
 * Hanya melebarkan, jadi data yang ada tidak berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer', function (Blueprint $table) {
            $table->string('nama_customer', 100)->change();
            $table->string('alamat', 255)->change();
        });

        Schema::table('petugas', function (Blueprint $table) {
            $table->string('nama_petugas', 50)->change();
        });

        Schema::table('mobil', function (Blueprint $table) {
            $table->string('merk', 50)->change();
        });
    }

    public function down(): void
    {
        // Sengaja kosong: menyempitkan kolom bisa memotong data yang sudah tersimpan.
    }
};
