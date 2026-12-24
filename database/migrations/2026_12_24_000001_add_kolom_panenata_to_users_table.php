<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('google_id')->nullable()->unique()->after('password');
            // AB-04: satu nomor HP hanya untuk satu akun. Kosong dulu, diminta saat memesan.
            $table->string('no_hp', 20)->nullable()->unique()->after('google_id');
            $table->string('peran', 20)->default('pembeli')->after('no_hp');
            $table->string('status', 20)->default('aktif')->after('peran');
            // AB-14: akun terhapus masih bisa dikembalikan.
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropUnique(['no_hp']);
            $table->dropSoftDeletes();
            $table->dropColumn(['google_id', 'no_hp', 'peran', 'status']);
        });
    }
};
