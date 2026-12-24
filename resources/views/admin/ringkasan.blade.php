@php
    use App\Support\Format;

    $banyak = $perluDibagi->count() + $mintaBatal->count() + ($petaniMenunggu->isNotEmpty() ? 1 : 0) + ($siapTransfer->banyak ? 1 : 0);
@endphp

<x-layout.dashboard :judul="$banyak ? 'Hari ini ada '.$banyak.' yang perlu diurus' : 'Hari ini semua sudah beres'" :keterangan="today()->translatedFormat('l, j F')">
    @if ($banyak)
        <x-kotak warna="hijau" class="py-2.5!">
            <ul>
                @foreach ($perluDibagi as $panen)
                    <x-tugas-admin judul="Bagi kuota {{ $panen->nama }}" :href="route('admin.kuota.lihat', $panen)" tombol="Bagi kuota">Hasil timbang {{ Format::kg($panen->hasil_kg) }}, dipesan {{ Format::kg($panen->dipesan ?? 0) }}</x-tugas-admin>
                @endforeach
                @if ($petaniMenunggu->isNotEmpty())
                    <x-tugas-admin judul="{{ $petaniMenunggu->count() }} petani menunggu persetujuan" :href="route('admin.petani')" tombol="Periksa">{{ $petaniMenunggu->take(3)->implode(', ') }}{{ $petaniMenunggu->count() > 3 ? ', dan lainnya' : '' }}</x-tugas-admin>
                @endif
                @foreach ($mintaBatal as $panen)
                    <x-tugas-admin judul="{{ $panen->petani->name }} minta batal {{ $panen->nama }}" :href="route('admin.panen', ['pilih' => $panen])" tombol="Periksa">{{ $panen->pemesan_dp }} pesanan, DP {{ Format::rupiah((int) $panen->uang_masuk) }} akan dikembalikan</x-tugas-admin>
                @endforeach
                @if ($siapTransfer->banyak)
                    <x-tugas-admin judul="{{ $siapTransfer->banyak }} transfer belum dikirim" :href="route('admin.pembayaran')" tombol="Transfer">Totalnya {{ Format::rupiah((int) $siapTransfer->jumlah) }}</x-tugas-admin>
                @endif
            </ul>
        </x-kotak>
    @endif

    <div class="flex flex-wrap items-stretch gap-6">
        <x-kotak class="flex-[999_1_520px] max-laptop:basis-full">
            <div class="mb-5 flex items-baseline justify-between gap-4">
                <h2 class="text-judul-kotak">Pembayaran terbaru</h2>
                <a href="{{ route('admin.pembayaran') }}" class="py-2.5 whitespace-nowrap underline underline-offset-4">Lihat semua</a>
            </div>
            @if ($terbaru->isEmpty())
                <p class="text-redup">Belum ada pembayaran.</p>
            @else
                <x-tabel>
                    <x-slot:kepala><th scope="col">Pembeli</th><th scope="col" class="kiri">Untuk</th><th scope="col">Jumlah</th><th scope="col">Status</th></x-slot:kepala>
                    @foreach ($terbaru as $satu)
                        <tr>
                            <th scope="row">{{ $satu->pesanan->pembeli->name }}</th>
                            <td data-label="Untuk" class="kiri">{{ $satu->jenis->label() }}, {{ $satu->panen->nama }}</td>
                            <td data-label="Jumlah">{{ Format::rupiah($satu->jumlah) }}</td>
                            <td data-label="Status"><x-status :status="$satu->status" /></td>
                        </tr>
                    @endforeach
                </x-tabel>
            @endif
        </x-kotak>

        <x-kotak class="flex-[1_1_360px] max-laptop:basis-full" judul="Dipesan dari perkiraan panen">
            @forelse ($dibuka as $panen)
                <div class="mb-[18px]">
                    <p class="mb-[7px]">{{ $panen->nama }}</p>
                    <x-batang-kuota :dipesan="$panen->dipesan ?? 0" :perkiraan="$panen->perkiraan_kg" />
                </div>
            @empty
                <p class="text-redup">Tidak ada panen yang sedang dibuka.</p>
            @endforelse
            <p class="mt-5 text-redup">Warna bata: pesanan melebihi perkiraan, kuota akan dibagi.</p>
        </x-kotak>
    </div>
</x-layout.dashboard>
