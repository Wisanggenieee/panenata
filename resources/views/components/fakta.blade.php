{{-- Fakta singkat berjajar. Isi slot dengan <div><dt>nama</dt><dd>nilai</dd></div>. --}}
<dl {{ $attributes->class('angka flex flex-wrap gap-x-9 gap-y-3 max-laptop:grid max-laptop:grid-cols-2 max-laptop:gap-x-4 [&_dd]:font-semibold [&_dt]:text-label [&_dt]:text-redup') }}>{{ $slot }}</dl>
