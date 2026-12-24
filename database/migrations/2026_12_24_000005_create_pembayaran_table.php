<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->unique();
            $table->foreignId('panen_id')->constrained('panen')->restrictOnDelete();
            // Kosong untuk penyaluran, karena uangnya untuk petani dan bukan milik satu pesanan.
            $table->foreignId('pesanan_id')->nullable()->constrained('pesanan')->restrictOnDelete();
            $table->string('jenis', 20);
            $table->unsignedBigInteger('jumlah')->comment('rupiah');
            $table->string('status', 20)->default('menunggu');
            $table->string('id_midtrans')->nullable()->unique();
            $table->dateTime('dibayar_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
