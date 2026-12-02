<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Email customer + log email pengingat yang sudah dikirim (agar tidak terkirim dua kali).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('customer', 'email')) {
            Schema::table('customer', function (Blueprint $table) {
                $table->string('email', 100)->nullable()->after('no_telpon');
            });
        }

        // Tanpa foreign key: kolom sewa.id_sewa memakai collation lama yang berbeda.
        Schema::create('pengingat_email', function (Blueprint $table) {
            $table->id();
            $table->string('id_sewa', 11)->index();
            $table->string('jenis', 20);
            $table->string('email', 100);
            $table->string('status', 10); // terkirim | gagal
            $table->text('error')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['id_sewa', 'jenis', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengingat_email');
        Schema::table('customer', fn (Blueprint $table) => $table->dropColumn('email'));
    }
};
