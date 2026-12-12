
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pelanggan', function (Blueprint $table) {
            $table->id();

            $table->string('kode_pelanggan')->unique();
            $table->string('nama_lengkap');
            $table->string('nik', 16)->unique();
            $table->string('jenis_kelamin', 20)->nullable();

            $table->string('nomor_hp', 20);
            $table->string('email')->nullable()->unique();

            $table->text('alamat');
            $table->string('nomor_sim', 30)->nullable();

            $table->date('tanggal_lahir')->nullable();

            $table->enum('status', [
                'aktif',
                'nonaktif'
            ])->default('aktif');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pelanggan');
    }
};
