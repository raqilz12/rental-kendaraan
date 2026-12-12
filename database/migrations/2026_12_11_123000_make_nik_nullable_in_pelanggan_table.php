<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pelanggan', function (Blueprint $table) {
            $table->string('nik')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Tidak mengembalikan nik menjadi wajib,
        // karena mungkin sudah ada data pelanggan tanpa NIK.
    }
};
