<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Riwayat servis mobil, dipakai untuk menghitung kapan servis berikutnya jatuh tempo. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('servis_mobil')) {
            // Sisa percobaan migrasi yang gagal di tengah jalan (tabel kosong tanpa foreign key): buat ulang.
            if (DB::table('servis_mobil')->exists()) {
                return;
            }
            Schema::drop('servis_mobil');
        }

        // Database lama memakai INT bertanda untuk mobil.id_mobil, instalasi baru UNSIGNED.
        // Tipe kolom foreign key harus sama persis.
        $kolom = collect(Schema::getColumns('mobil'))->firstWhere('name', 'id_mobil');
        $unsigned = str_contains(strtolower((string) ($kolom['type'] ?? '')), 'unsigned');

        Schema::create('servis_mobil', function (Blueprint $table) use ($unsigned) {
            $table->id();
            $table->integer('id_mobil', false, $unsigned)->index();
            $table->date('tanggal');
            $table->string('catatan', 200)->nullable();
            $table->decimal('biaya', 15, 0)->default(0);
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('id_mobil')->references('id_mobil')->on('mobil')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servis_mobil');
    }
};
