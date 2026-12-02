<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foto & catatan kondisi mobil saat serah terima dan pengembalian, plus biaya kerusakan
 * yang ditagih terpisah dari denda keterlambatan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('foto_kondisi')) {
            Schema::create('foto_kondisi', function (Blueprint $table) {
                $table->id();
                $table->string('id_sewa', 11)->index();
                $table->string('tahap', 10); // serah | kembali
                $table->string('file');
                $table->timestamp('created_at')->useCurrent();
            });
        }

        Schema::table('sewa', function (Blueprint $table) {
            if (! Schema::hasColumn('sewa', 'catatan_serah')) {
                $table->string('catatan_serah', 255)->nullable();
            }
            if (! Schema::hasColumn('sewa', 'catatan_kembali')) {
                $table->string('catatan_kembali', 255)->nullable();
            }
            if (! Schema::hasColumn('sewa', 'biaya_kerusakan')) {
                $table->decimal('biaya_kerusakan', 15, 0)->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foto_kondisi');
        Schema::table('sewa', fn (Blueprint $table) => $table->dropColumn(['catatan_serah', 'catatan_kembali', 'biaya_kerusakan']));
    }
};
