{{-- Slot kaki untuk baris jumlah. Isi slot kepala dengan <th scope="col">. Tiap <td> diberi data-label untuk tampilan HP. --}}
<div class="bungkus-tabel">
    <table {{ $attributes->class('tabel') }}>
        <thead>
            <tr>{{ $kepala }}</tr>
        </thead>
        <tbody>{{ $slot }}</tbody>
        @isset($kaki)
            <tfoot>{{ $kaki }}</tfoot>
        @endisset
    </table>
</div>
