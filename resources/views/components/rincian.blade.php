{{-- Isi slot dengan pasangan <dt> dan <dd>. --}}
<dl {{ $attributes->class('grid grid-cols-[130px_minmax(0,1fr)] gap-x-4 gap-y-2.5 [&_dd]:font-medium [&_dd]:break-words [&_dt]:text-redup') }}>{{ $slot }}</dl>
