@php
    use App\Support\Format;
@endphp

<x-layout.dashboard judul="Pembagian Kuota" :keterangan="$menunggu->isEmpty() ? 'Tidak ada yang menunggu dibagi' : $menunggu->count().' panen menunggu dibagi'">
    @if ($menunggu->isNotEmpty())
        <x-kotak judul="Menunggu dicocokkan" warna="hijau">
            <ul>
                @foreach ($menunggu as $panen)
                    <li class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 border-garis-pucat py-4 not-first:border-t first:pt-0 last:pb-0">
                        <div>
                            <h3 class="font-semibold">{{ $panen->nama }}</h3>
                            <p class="text-redup">{{ $panen->petani->name }}, hasil {{ Format::kg($panen->hasil_kg) }} dari pesanan {{ Format::kg($panen->dipesan ?? 0) }}</p>
                        </div>
                        <x-tombol :href="route('admin.kuota.lihat', $panen)">Cocokkan</x-tombol>
                    </li>
                @endforeach
            </ul>
        </x-kotak>
    @endif

    <x-kotak judul="Sudah dikunci">
        @if ($terkunci->isEmpty())
            <x-kosong judul="Belum ada pembagian">Panen yang sudah dibagi muncul di sini.</x-kosong>
        @else
            <x-tabel>
                <x-slot:kepala><th scope="col">Panen</th><th scope="col">Petani</th><th scope="col">Dipesan</th><th scope="col">Hasil</th><th scope="col">Dikunci</th><th scope="col"><span class="sr-only">Aksi</span></th></x-slot:kepala>
                @foreach ($terkunci as $panen)
                    <tr>
                        <th scope="row">{{ $panen->nama }}</th>
                        <td data-label="Petani">{{ $panen->petani->name }}</td>
                        <td data-label="Dipesan">{{ Format::kg($panen->dipesan ?? 0) }}</td>
                        <td data-label="Hasil">{{ Format::kg($panen->hasil_kg) }}</td>
                        <td data-label="Dikunci">{{ Format::tanggalJam($panen->dikunci_pada) }}</td>
                        <td><a href="{{ route('admin.kuota.lihat', $panen) }}" class="underline underline-offset-4">Lihat<span class="sr-only"> pembagian {{ $panen->nama }}</span></a></td>
                    </tr>
                @endforeach
            </x-tabel>
        @endif
    </x-kotak>
    <x-halaman :daftar="$terkunci" />
</x-layout.dashboard>
