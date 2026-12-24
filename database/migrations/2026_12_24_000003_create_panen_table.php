<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('panen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('petani_id')->constrained('users')->restrictOnDelete();
            $table->string('nama');
            $table->unsignedBigInteger('harga')->comment('rupiah per kg');
            $table->decimal('perkiraan_kg', 8, 1);
            $table->decimal('batas_per_orang', 8, 1)->comment('kg');
            $table->date('tanggal_panen');
            $table->dateTime('jadwal_ambil');
            $table->string('lokasi_ambil');
            $table->json('foto')->comment('1 sampai 4 alamat foto');
            $table->decimal('hasil_kg', 8, 1)->nullable();
            $table->string('foto_timbangan')->nullable();
            $table->string('status', 20)->default('dibuka')->index();
            $table->dateTime('dikunci_pada')->nullable();
            $table->text('alasan_batal')->nullable();
            $table->boolean('tampil')->default(true);
            $table->timestamps();
            // AB-14: panen terhapus masih bisa dikembalikan.
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('panen');
    }
};
