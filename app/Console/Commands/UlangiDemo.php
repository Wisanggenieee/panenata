<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('demo:ulang {--ya : Langsung jalan tanpa bertanya}')]
#[Description('Mengosongkan database, lalu mengisinya lagi dengan data demo')]
class UlangiDemo extends Command
{
    public function handle(): int
    {
        // Di web sungguhan, perintah ini akan menghapus data pembeli dan petani asli.
        if (! app()->environment('local', 'testing')) {
            $this->error('Perintah ini hanya boleh jalan di laptop (APP_ENV local).');

            return self::FAILURE;
        }

        if (! $this->option('ya') && ! $this->confirm('Semua isi database akan dihapus dan diganti data demo. Lanjut?')) {
            $this->info('Tidak jadi. Data tidak berubah.');

            return self::SUCCESS;
        }

        $hasil = $this->call('migrate:fresh', ['--seed' => true]);

        if ($hasil === self::SUCCESS) {
            $this->info('Data demo sudah kembali ke awal. Password semua akun: password');
        }

        return $hasil;
    }
}
