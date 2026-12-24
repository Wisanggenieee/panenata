{{-- Slot kaki untuk baris jumlah. Isi slot kepala dengan <th scope="col">. Tiap <td> diberi data-label untuk tampilan HP. --}}
<div class="bungkus-tabel">
    <table {{ $attributes->class('tabel') }}>
        <thead>
            <tr>{{ $kepala }}</tr>
        </thead>
        <tbody>{{ $slot }}</tbody>
        @isset($kaki)
            {{-- Tanpa kelas ini, baris jumlah terulang di tiap lembar cetakan. --}}
            <tfoot class="print:table-row-group">{{ $kaki }}</tfoot>
        @endisset
    </table>
</div>
