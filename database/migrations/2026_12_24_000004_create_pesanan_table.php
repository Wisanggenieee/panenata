<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->foreignId('panen_id')->constrained('panen')->restrictOnDelete();
            $table->foreignId('pembeli_id')->constrained('users')->restrictOnDelete();
            $table->decimal('jumlah_kg', 8, 1);
            // Disalin dari panen, supaya tagihan lama tidak ikut berubah.
            $table->unsignedBigInteger('harga')->comment('rupiah per kg saat memesan');
            $table->decimal('jatah_kg', 8, 1)->nullable();
            $table->string('status', 20)->default('menunggu_dp');
            $table->string('kode_ambil', 4)->nullable();
            $table->dateTime('batas_bayar')->nullable();
            $table->string('bank_kembali', 50)->nullable();
            $table->string('rekening_kembali', 50)->nullable();
            $table->timestamps();

            // Dipakai jadwal otomatis untuk mencari pesanan yang lewat batas (AB-02, AB-07).
            $table->index(['status', 'batas_bayar']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};
