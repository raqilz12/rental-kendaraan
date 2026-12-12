<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE users
                MODIFY role ENUM('admin', 'petugas', 'customer')
                NOT NULL DEFAULT 'customer'
            ");

            return;
        }

        // SQLite (dipakai test) tidak mengenal MODIFY ... ENUM,
        // jadi ubah definisi kolom lewat schema builder.
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'petugas', 'customer'])
                ->default('customer')
                ->change();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE users
                MODIFY role ENUM('admin', 'petugas')
                NOT NULL DEFAULT 'petugas'
            ");

            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'petugas'])
                ->default('petugas')
                ->change();
        });
    }
};
