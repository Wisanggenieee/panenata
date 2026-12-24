@props(['jenis' => 'berhasil'])

{{-- role membuat pembaca layar langsung membacakan pesannya. --}}
<div role="{{ $jenis === 'salah' ? 'alert' : 'status' }}" {{ $attributes->class(['flex min-h-12 items-center rounded-foto px-6 py-3', 'bg-zaitun-tua text-krem' => $jenis === 'berhasil', 'bg-status-merah text-status-merah-teks' => $jenis === 'salah']) }}>
    {{ $slot }}
</div>
