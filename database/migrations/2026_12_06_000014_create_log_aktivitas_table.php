<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak aktivitas petugas: siapa melakukan apa, kapan, pada data mana.
 * Nama petugas disimpan juga agar log tetap terbaca walau akunnya dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_aktivitas', function (Blueprint $table) {
            $table->id();
            $table->integer('id_petugas')->nullable()->index();
            $table->string('nama_petugas', 50)->nullable();
            $table->string('aksi', 30)->index();
            $table->string('subjek', 20)->nullable();      // sewa | customer | mobil | petugas | akun
            $table->string('subjek_id', 20)->nullable();
            $table->string('keterangan', 255);
            $table->json('rincian')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['subjek', 'subjek_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_aktivitas');
    }
};
