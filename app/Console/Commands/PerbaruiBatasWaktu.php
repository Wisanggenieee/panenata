<?php

namespace App\Console\Commands;

use App\Services\BatasWaktu;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('panenata:batas-waktu')]
#[Description('Membatalkan DP yang lewat 24 jam, menghanguskan pelunasan yang lewat 2 hari, dan menyelesaikan panen yang lewat 2 hari dari jadwal ambil')]
class PerbaruiBatasWaktu extends Command
{
    /** Aman dijalankan berkali-kali, karena yang sudah diproses tidak terpilih lagi. */
    public function handle(BatasWaktu $batasWaktu): int
    {
        $hasil = $batasWaktu->jalankan();

        $this->info("Batal {$hasil['batal']}, hangus {$hasil['hangus']}, selesai {$hasil['selesai']}, ditunda {$hasil['ditunda']}.");

        return self::SUCCESS;
    }
}
