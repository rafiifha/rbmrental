<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Untuk fitur "Ingat saya" di halaman login. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('petugas', 'remember_token')) {
            Schema::table('petugas', fn (Blueprint $table) => $table->rememberToken());
        }
    }

    public function down(): void
    {
        Schema::table('petugas', fn (Blueprint $table) => $table->dropRememberToken());
    }
};
