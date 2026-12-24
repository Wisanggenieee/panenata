<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profil_petani', function (Blueprint $table) {
            $table->id();
            // Unik, karena satu petani hanya punya satu profil.
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('desa');
            $table->decimal('luas_lahan', 8, 2)->comment('hektare');
            $table->string('tanaman_utama');
            $table->string('foto_lahan');
            $table->string('bank', 50);
            $table->string('no_rekening', 50);
            $table->string('status_persetujuan', 20)->default('menunggu');
            $table->text('alasan_ditolak')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profil_petani');
    }
};
