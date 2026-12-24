<?php

namespace Tests\Unit\Support;

use App\Support\Format;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class FormatTest extends TestCase
{
    #[TestWith([0, 'Rp0'])]
    #[TestWith([900, 'Rp900'])]
    #[TestWith([20000, 'Rp20.000'])]
    #[TestWith([1250000, 'Rp1.250.000'])]
    #[TestWith([-180000, '-Rp180.000'])]
    public function test_rupiah_memakai_titik_ribuan(int $jumlah, string $hasil): void
    {
        $this->assertSame($hasil, Format::rupiah($jumlah));
    }

    #[TestWith([0, '0 kg'])]
    #[TestWith([30, '30 kg'])]
    #[TestWith([6.7, '6,7 kg'])]
    #[TestWith(['10.0', '10 kg'])]
    #[TestWith(['1250.5', '1.250,5 kg'])]
    public function test_kg_memakai_koma_dan_membuang_nol_di_belakang(int|float|string $berat, string $hasil): void
    {
        $this->assertSame($hasil, str_replace("\u{00A0}", ' ', Format::kg($berat)));
    }

    public function test_tanggal_berbahasa_indonesia(): void
    {
        $tanggal = CarbonImmutable::parse('2027-01-15 10:20');

        $this->assertSame('15 Januari 2027', Format::tanggal($tanggal));
        $this->assertSame('15 Jan', Format::tanggalPendek($tanggal));
        $this->assertSame('15 Jan, 10.20', Format::tanggalJam($tanggal));
    }
}
