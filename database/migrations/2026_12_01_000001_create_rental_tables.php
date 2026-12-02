<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema tabel warisan dari aplikasi PHP native.
 *
 * Database `rental` yang sudah berjalan sudah memiliki tabel-tabel ini,
 * jadi setiap tabel hanya dibuat jika belum ada (instalasi baru / testing).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('petugas')) {
            Schema::create('petugas', function (Blueprint $table) {
                $table->integer('id_petugas')->primary();
                $table->string('nama_petugas', 30);
                $table->string('username', 30);
                $table->string('password', 30);
            });
        }

        if (! Schema::hasTable('customer')) {
            Schema::create('customer', function (Blueprint $table) {
                $table->integer('id_customer')->primary();
                $table->string('nama_customer', 30);
                $table->string('gender', 20);
                $table->string('no_telpon', 15)->nullable();
                $table->string('alamat', 30);
                $table->string('foto_identitas')->nullable();
            });
        }

        if (! Schema::hasTable('mobil')) {
            Schema::create('mobil', function (Blueprint $table) {
                $table->increments('id_mobil');
                $table->integer('kode_type')->default(0);
                $table->string('merk', 30);
                $table->longText('gambar');
                $table->string('no_plat', 11);
                $table->string('warna', 15);
                $table->year('tahun');
                $table->decimal('harga', 40, 0)->index();
                $table->string('status', 30);
            });
        }

        if (! Schema::hasTable('sewa')) {
            Schema::create('sewa', function (Blueprint $table) {
                $table->string('id_sewa', 11)->primary();
                $table->integer('id_customer')->nullable();
                $table->unsignedInteger('id_mobil');
                $table->decimal('harga', 40, 0);
                $table->decimal('denda', 10, 2)->default(0);
                $table->decimal('bayar', 10, 2)->default(0);
                $table->decimal('uang_kembali', 10, 2)->default(0);
                $table->date('tlg_sewa');
                $table->time('jam_sewa')->nullable();
                $table->date('tgl_pengembalian')->nullable();
                $table->time('jam_pengembalian')->nullable();
                $table->date('tgl_kembali');
                $table->time('jam_kembali')->nullable();
                $table->string('status', 50)->nullable()->default('Tidak Selesai');

                $table->foreign('id_customer')->references('id_customer')->on('customer')
                    ->cascadeOnDelete()->cascadeOnUpdate();
                $table->foreign('id_mobil')->references('id_mobil')->on('mobil')
                    ->cascadeOnDelete()->cascadeOnUpdate();
            });
        }
    }

    public function down(): void
    {
        // Sengaja kosong: tabel ini berisi data bisnis milik aplikasi lama,
        // jangan pernah dihapus lewat rollback.
    }
};
