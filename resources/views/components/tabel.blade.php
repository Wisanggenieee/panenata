{{-- Isi slot kepala dengan <th scope="col">. Tiap <td> diberi data-label untuk tampilan HP. --}}
<div class="bungkus-tabel">
    <table {{ $attributes->class('tabel') }}>
        <thead>
            <tr>{{ $kepala }}</tr>
        </thead>
        <tbody>{{ $slot }}</tbody>
    </table>
</div>
