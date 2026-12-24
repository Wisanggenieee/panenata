<?php

namespace App\Console\Commands;

use App\Enums\Peran;
use App\Http\Requests\DaftarRequest;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('admin:buat')]
#[Description('Membuat akun admin Panenata')]
class BuatAdmin extends Command
{
    public function handle(): int
    {
        // Password ditanyakan, bukan ditulis di perintah, supaya tidak tersimpan di riwayat terminal.
        $pemeriksa = Validator::make([
            'name' => $this->ask('Nama lengkap'),
            'email' => $this->ask('Email'),
            'password' => $this->secret('Password (tidak terlihat saat diketik)'),
        ], DaftarRequest::aturanAkun());

        if ($pemeriksa->fails()) {
            foreach ($pemeriksa->errors()->all() as $pesan) {
                $this->error($pesan);
            }

            return self::FAILURE;
        }

        $admin = new User($pemeriksa->validated());
        $admin->peran = Peran::Admin;
        $admin->save();

        $this->info("Akun admin {$admin->email} sudah jadi.");

        return self::SUCCESS;
    }
}
